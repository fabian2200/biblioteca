<?php

namespace App\Console\Commands;

use App\Support\RespaldoMongo;
use Illuminate\Console\Command;
use MongoDB\Client;

class MongoRespaldar extends Command
{
    protected $signature = 'mongo:respaldar {--base= : Base a respaldar (por defecto la configurada)} {--destino= : Carpeta de salida}';

    protected $description = 'Respalda una base MongoDB en archivos JSON Lines (solo lectura sobre la base).';

    public function handle(): int
    {
        $nombre = $this->option('base') ?: config('mongo.database');
        $destino = $this->option('destino') ?: storage_path('app/respaldos/'.$nombre.'-'.date('Ymd-His'));

        try {
            $conteos = (new RespaldoMongo())->respaldar(
                (new Client(config('mongo.uri')))->selectDatabase($nombre),
                $destino
            );
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Respaldo de '{$nombre}' en {$destino}");
        foreach ($conteos as $coleccion => $cuenta) {
            $this->line(sprintf('  %-28s %d', $coleccion, $cuenta));
        }

        return self::SUCCESS;
    }
}
