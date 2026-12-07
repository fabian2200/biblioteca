<?php

namespace App\Console\Commands;

use App\Support\Contrasena;
use Illuminate\Console\Command;
use MongoDB\Client;

class UsuariosHashearPasswords extends Command
{
    protected $signature = 'usuarios:hashear-passwords {--confirmo-respaldo : Confirma que hay un respaldo reciente (mongo:respaldar)} {--forzar : Permite ejecutarlo en una base que no termina en _test}';

    protected $description = 'Convierte a hash las contraseñas que siguen en texto plano (idempotente; los hashes no se tocan).';

    public function handle(): int
    {
        $base = (string) config('mongo.database');

        if (! $this->option('confirmo-respaldo')) {
            $this->error('Haz un respaldo (php artisan mongo:respaldar) y repite con --confirmo-respaldo.');

            return self::FAILURE;
        }

        if (! str_ends_with($base, '_test') && ! $this->option('forzar')) {
            $this->error("Por seguridad solo se ejecuta en bases que terminan en '_test'. Usa --forzar para '{$base}'.");

            return self::FAILURE;
        }

        $usuarios = (new Client(config('mongo.uri')))->selectDatabase($base)->selectCollection('usuarios');
        $convertidas = 0;

        foreach ($usuarios->find(['password' => ['$type' => 'string']], ['projection' => ['password' => 1]]) as $usuario) {
            if (Contrasena::esHash($usuario->password) || $usuario->password === '') {
                continue;
            }

            $usuarios->updateOne(['_id' => $usuario->_id], ['$set' => ['password' => Contrasena::hacer($usuario->password)]]);
            $convertidas++;
        }

        $this->info("Convertidas: {$convertidas}");

        return self::SUCCESS;
    }
}
