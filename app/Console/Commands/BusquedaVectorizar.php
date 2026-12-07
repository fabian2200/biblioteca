<?php

namespace App\Console\Commands;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ContenidoRepositorio;
use App\Repositories\VectoresRepositorio;
use App\Support\Ia\ProveedorIa;
use App\Support\Ia\Vectores;
use Illuminate\Console\Command;

class BusquedaVectorizar extends Command
{
    private const LOTE = 32;

    private const LARGO_TEXTO = 1000;

    protected $signature = 'busqueda:vectorizar {--base= : Base de datos (por defecto la configurada)}';

    protected $description = 'Calcula los vectores de significado de los contenidos (solo los nuevos o cambiados) para la búsqueda semántica. Necesita IA_MODELO_EMBEDDINGS y Ollama.';

    public function handle(ContenidoRepositorio $contenido, VectoresRepositorio $vectores, ProveedorIa $ia): int
    {
        if ($this->option('base')) {
            config(['mongo.database' => (string) $this->option('base')]);
        }
        $modelo = (string) config('ia.modelo_embeddings');
        if ($modelo === '') {
            $this->error('Define IA_MODELO_EMBEDDINGS (por ejemplo bge-m3) en .env.');

            return self::FAILURE;
        }

        $guardado = $vectores->estado();
        $existentes = [];
        $pendientes = [];
        $hechos = 0;

        try {
            foreach ($contenido->paraVectorizar() as $doc) {
                $id = (int) $doc->id;
                $existentes[$id] = true;
                $texto = trim(($doc->titulo ?? '')."\n".mb_substr((string) ($doc->contenido_texto ?? ''), 0, self::LARGO_TEXTO));
                $hash = md5($modelo.'|'.$texto);

                $al_dia = isset($guardado[$id]) && $guardado[$id]['modelo'] === $modelo && $guardado[$id]['hash'] === $hash;
                if ($texto === '' || $al_dia) {
                    continue;
                }
                $pendientes[] = ['id' => $id, 'texto' => $texto, 'hash' => $hash];
                if (count($pendientes) === self::LOTE) {
                    $hechos += $this->guardarLote($pendientes, $modelo, $ia, $vectores);
                    $pendientes = [];
                    $this->output->write('.');
                }
            }
            $hechos += $this->guardarLote($pendientes, $modelo, $ia, $vectores);
        } catch (ErrorDeNegocio $e) {
            $this->error('No se pudo vectorizar: '.$e->getMessage());

            return self::FAILURE;
        }

        $huerfanos = array_values(array_diff(array_keys($guardado), array_keys($existentes)));
        $vectores->quitar($huerfanos);

        $this->newLine();
        $this->info("{$hechos} vectorizados, ".count($huerfanos).' retirados (modelo '.$modelo.', base '.config('mongo.database').').');

        return self::SUCCESS;
    }

    /**
     * @param  array<int, array{id: int, texto: string, hash: string}>  $pendientes
     * @return int cuántos guardó
     */
    private function guardarLote(array $pendientes, string $modelo, ProveedorIa $ia, VectoresRepositorio $vectores): int
    {
        if ($pendientes === []) {
            return 0;
        }

        $v = $ia->embeber(array_column($pendientes, 'texto'));
        foreach ($pendientes as $i => $p) {
            $vectores->guardar($p['id'], $modelo, $p['hash'], Vectores::empaquetar($v[$i]));
        }

        return count($pendientes);
    }
}
