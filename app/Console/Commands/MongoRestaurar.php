<?php

namespace App\Console\Commands;

use App\Support\RespaldoMongo;
use Illuminate\Console\Command;
use MongoDB\Client;

class MongoRestaurar extends Command
{
    protected $signature = 'mongo:restaurar {carpeta : Carpeta creada por mongo:respaldar} {--base= : Base destino (obligatoria)} {--forzar : Permite restaurar en una base que no termina en _test}';

    protected $description = 'Restaura un respaldo JSON Lines en una base MongoDB.';

    public function handle(): int
    {
        $base = $this->option('base');

        if (! $base) {
            $this->error('Indica la base destino con --base=.');

            return self::FAILURE;
        }

        if (! str_ends_with($base, '_test') && ! $this->option('forzar')) {
            $this->error("Por seguridad solo se restaura en bases que terminan en '_test'. Usa --forzar para '{$base}'.");

            return self::FAILURE;
        }

        try {
            $conteos = (new RespaldoMongo())->restaurar(
                $this->argument('carpeta'),
                (new Client(config('mongo.uri')))->selectDatabase($base)
            );
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info("Restaurado en '{$base}'");
        foreach ($conteos as $coleccion => $cuenta) {
            $this->line(sprintf('  %-28s %d', $coleccion, $cuenta));
        }

        return self::SUCCESS;
    }
}
