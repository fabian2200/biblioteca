<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use MongoDB\Client;

class E2eLimpiar extends Command
{
    /** Única base que este comando puede borrar: la efímera de los E2E (se crea al empezar y se borra al terminar). */
    private const EFIMERA = '/^ped_e2e(_[a-z0-9]+)*_dev$/';

    protected $signature = 'e2e:limpiar {--base=ped_e2e_dev : Base efímera de los E2E (debe llamarse ped_e2e…_dev)}';

    protected $description = 'Borra la base efímera de las pruebas E2E. Se niega con cualquier otro nombre (nunca toca la real ni la de desarrollo).';

    public function handle(): int
    {
        $base = (string) $this->option('base');
        if (! preg_match(self::EFIMERA, $base)) {
            $this->error("Por seguridad solo se borra la base efímera de los E2E (ped_e2e_dev); recibí '{$base}'.");

            return self::FAILURE;
        }

        (new Client(config('mongo.uri')))->dropDatabase($base);
        $this->info("Base efímera '{$base}' borrada (si existía).");

        return self::SUCCESS;
    }
}
