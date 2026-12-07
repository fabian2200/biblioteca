<?php

namespace App\Console\Commands;

use App\Mongo\Conexion;
use App\Support\Corrector\IndiceCorrector;
use Illuminate\Console\Command;

class CorrectorConstruir extends Command
{
    protected $signature = 'corrector:construir {--base= : Base de datos de origen (por defecto la configurada)}';

    protected $description = 'Construye el índice del corrector (storage/app/corrector/indice.sqlite) con la colección palabras y el vocabulario del catálogo. Repetir tras cargar contenido o palabras nuevas.';

    public function handle(Conexion $mongo, IndiceCorrector $indice): int
    {
        if ($this->option('base')) {
            config(['mongo.database' => (string) $this->option('base')]);
        }

        $inicio = microtime(true);
        $frecuencias = [];

        // Vocabulario general: cada palabra del diccionario cuenta una vez.
        foreach ($mongo->coleccion('palabras')->find([], ['projection' => ['palabra' => 1]]) as $doc) {
            $this->contar($frecuencias, (string) ($doc->palabra ?? ''), 1);
        }

        // Vocabulario del catálogo: cada aparición suma, así sus palabras ganan los empates.
        $proyeccion = ['projection' => ['titulo' => 1, 'contenido_texto' => 1]];
        foreach ($mongo->coleccion('contenido_busqueda')->find([], $proyeccion) as $doc) {
            $texto = ($doc->titulo ?? '').' '.($doc->contenido_texto ?? '');
            preg_match_all('/\p{L}{'.IndiceCorrector::LARGO_MINIMO.',}/u', (string) $texto, $palabras);
            foreach ($palabras[0] as $palabra) {
                $this->contar($frecuencias, $palabra, 1);
            }
        }

        $n = $indice->construir($frecuencias);
        $mb = round(filesize($indice->ruta()) / 1048576, 1);
        $this->info(sprintf('Índice del corrector: %d palabras, %s MB, %.1f s (%s)', $n, $mb, microtime(true) - $inicio, $indice->ruta()));

        return self::SUCCESS;
    }

    /** @param array<string, int> $frecuencias */
    private function contar(array &$frecuencias, string $palabra, int $veces): void
    {
        $palabra = mb_strtolower(trim($palabra));
        if ($palabra !== '' && preg_match('/^\p{L}+$/u', $palabra)) {
            $frecuencias[$palabra] = ($frecuencias[$palabra] ?? 0) + $veces;
        }
    }
}
