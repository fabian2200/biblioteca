<?php

namespace App\Console\Commands;

use App\Exceptions\ErrorDeNegocio;
use App\Services\VectorizacionService;
use Illuminate\Console\Command;

class BusquedaVectorizar extends Command
{
    protected $signature = 'busqueda:vectorizar {--base= : Base de datos (por defecto la configurada)}';

    protected $description = 'Calcula los vectores de significado de los contenidos (solo los nuevos o cambiados) para la búsqueda semántica.';

    public function handle(VectorizacionService $vectorizacion): int
    {
        if ($this->option('base')) {
            config(['mongo.database' => (string) $this->option('base')]);
        }
        $modelo = (string) config('ia.modelo_embeddings');
        if ($modelo === '') {
            $this->error('Define IA_MODELO_EMBEDDINGS (por ejemplo bge-m3) en .env.');

            return self::FAILURE;
        }

        try {
            $r = $vectorizacion->vectorizar(fn () => $this->output->write('.'));
        } catch (ErrorDeNegocio $e) {
            $this->error('No se pudo vectorizar: '.$e->getMessage());

            return self::FAILURE;
        }

        $this->newLine();
        $this->info("{$r['hechos']} vectorizados, {$r['retirados']} retirados (modelo ".$modelo.', base '.config('mongo.database').').');

        return self::SUCCESS;
    }
}
