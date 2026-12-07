<?php

namespace App\Console\Commands;

use App\Support\HtmlSeguro;
use Illuminate\Console\Command;
use MongoDB\Client;

class ContenidoSanear extends Command
{
    protected $signature = 'contenido:sanear {--aplicar : Escribe los cambios (sin esto solo informa)} {--confirmo-respaldo : Confirma que hay un respaldo reciente (mongo:respaldar)} {--forzar : Permite aplicar en una base que no termina en _test}';

    protected $description = 'Sanea el HTML ya guardado (nombres, foros, publicaciones y sus respuestas). Por defecto solo informa.';

    /** colección => [campos del documento => modo, 'comentarios' => [campos de cada comentario => modo]] */
    private const REGLAS = [
        'usuarios' => ['nombre' => 'texto'],
        'foros' => ['titulo' => 'texto', 'descripcion' => 'enriquecido', 'comentarios' => ['respuesta' => 'enriquecido']],
        'publicaciones' => ['detalle' => 'texto', 'comentarios' => ['comentarioTexto' => 'texto']],
        'respuestas_comentarios' => ['respuesta' => 'enriquecido'],
        'respuesta_comentario_post' => ['comentarioTexto' => 'texto'],
        'cont_documento' => ['cont_documento' => 'contenido'],
        'cont_documento_modulos' => ['cont_documento' => 'contenido'],
    ];

    public function handle(): int
    {
        $aplicar = (bool) $this->option('aplicar');
        $base = (string) config('mongo.database');

        if ($aplicar) {
            if (! $this->option('confirmo-respaldo')) {
                $this->error('Haz un respaldo (php artisan mongo:respaldar) y repite con --confirmo-respaldo.');

                return self::FAILURE;
            }
            if (! str_ends_with($base, '_test') && ! $this->option('forzar')) {
                $this->error("Por seguridad solo se aplica en bases que terminan en '_test'. Usa --forzar para '{$base}'.");

                return self::FAILURE;
            }
        }

        $db = (new Client(config('mongo.uri')))->selectDatabase($base);
        $documentos = 0;

        foreach (self::REGLAS as $nombre => $reglas) {
            $coleccion = $db->selectCollection($nombre);

            foreach ($coleccion->find([]) as $doc) {
                $cambios = $this->cambios($doc, $reglas);
                if ($cambios === []) {
                    continue;
                }

                $documentos++;
                if ($aplicar) {
                    $coleccion->updateOne(['_id' => $doc->_id], ['$set' => $cambios]);
                }
            }
        }

        if ($aplicar) {
            $this->info("Sanitizados: {$documentos}");
        } else {
            $this->info("Documentos con HTML a sanear: {$documentos}");
            $this->line('Para escribir los cambios: --aplicar --confirmo-respaldo');
        }

        return self::SUCCESS;
    }

    /** @return array<string, string> ruta (con puntos) => valor limpio, solo de lo que cambia. */
    private function cambios(object $doc, array $reglas): array
    {
        $cambios = [];

        foreach ($reglas as $campo => $modo) {
            if ($campo === 'comentarios') {
                foreach ($doc->comentarios ?? [] as $i => $comentario) {
                    foreach ($modo as $subcampo => $submodo) {
                        $nuevo = $this->limpiar($comentario->$subcampo ?? null, $submodo);
                        if ($nuevo !== null) {
                            $cambios["comentarios.{$i}.{$subcampo}"] = $nuevo;
                        }
                    }
                }

                continue;
            }

            $nuevo = $this->limpiar($doc->$campo ?? null, $modo);
            if ($nuevo !== null) {
                $cambios[$campo] = $nuevo;
            }
        }

        return $cambios;
    }

    /** Devuelve el valor limpio si difiere del guardado; null si no hay nada que cambiar. */
    private function limpiar(mixed $valor, string $modo): ?string
    {
        if (! is_string($valor) || $valor === '') {
            return null;
        }

        $limpio = match ($modo) {
            'texto' => HtmlSeguro::texto($valor),
            'contenido' => HtmlSeguro::contenido($valor),
            default => HtmlSeguro::enriquecido($valor),
        };

        return $limpio !== $valor ? $limpio : null;
    }
}
