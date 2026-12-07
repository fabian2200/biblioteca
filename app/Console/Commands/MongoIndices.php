<?php

namespace App\Console\Commands;

use App\Support\IndicesMongo;
use Illuminate\Console\Command;
use MongoDB\Client;

class MongoIndices extends Command
{
    protected $signature = 'mongo:indices {--base= : Base donde crear los índices (por defecto la configurada)}';

    protected $description = 'Crea (si faltan) los índices de las consultas frecuentes. Es idempotente.';

    public function handle(): int
    {
        $nombre = $this->option('base') ?: config('mongo.database');
        $base = (new Client(config('mongo.uri')))->selectDatabase($nombre);

        $this->info("Índices en '{$nombre}':");
        foreach ((new IndicesMongo)->crear($base) as $coleccion => $n) {
            $this->line(sprintf('  %-28s %d', $coleccion, $n));
        }

        return self::SUCCESS;
    }
}
