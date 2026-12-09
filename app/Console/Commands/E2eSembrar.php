<?php

namespace App\Console\Commands;

use App\Mongo\Conexion;
use App\Support\Contrasena;
use Illuminate\Console\Command;

class E2eSembrar extends Command
{
    protected $signature = 'e2e:sembrar {--base=ped_biblioteca_dev : Base de desarrollo o prueba (debe terminar en _dev o _test)}';

    protected $description = 'Crea (o deja como están) las 3 cuentas de prueba de los E2E de Playwright en una base _dev/_test. Nunca toca la base real.';

    /** Las mismas cuentas que tests/E2E/cuentas.js */
    private const CUENTAS = [
        ['correo' => 'estudiante@prueba.test', 'clave' => 'Clave-Estudiante-1', 'tipo' => 'estudiante', 'estado' => 'Activo'],
        ['correo' => 'docente@prueba.test', 'clave' => 'Clave-Docente-1', 'tipo' => 'docente', 'estado' => 'Activo'],
        ['correo' => 'admin@prueba.test', 'clave' => 'Clave-Admin-1', 'tipo' => 'administrador', 'estado' => null],
    ];

    public function handle(): int
    {
        $base = (string) $this->option('base');
        if (! preg_match('/_(dev|test)$/', $base)) {
            $this->error("Por seguridad solo se siembra en bases que terminan en _dev o _test (recibí '{$base}').");

            return self::FAILURE;
        }
        config(['mongo.database' => $base]);
        $usuarios = app(Conexion::class)->coleccion('usuarios');

        $creadas = 0;
        foreach (self::CUENTAS as $c) {
            $r = $usuarios->updateOne(['correo' => $c['correo']], ['$setOnInsert' => array_filter([
                'correo' => $c['correo'],
                'password' => Contrasena::hacer($c['clave']),
                'nombre' => 'Usuario '.$c['tipo'],
                'imagen' => 'avatar.png',
                'tipo_registro' => $c['tipo'],
                'numero_comentarios' => 0,
                'estado' => $c['estado'],
            ], fn ($v) => $v !== null)], ['upsert' => true]);
            $creadas += $r->getUpsertedCount();
        }
        $this->info("Cuentas de prueba en {$base}: {$creadas} creadas, ".(count(self::CUENTAS) - $creadas).' ya existían.');

        return self::SUCCESS;
    }
}
