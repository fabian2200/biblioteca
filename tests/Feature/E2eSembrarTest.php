<?php

namespace Tests\Feature;

use App\Support\Contrasena;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class E2eSembrarTest extends TestCase
{
    use UsaMongoDePrueba;

    public function test_se_niega_en_la_base_real_y_en_cualquier_base_sin_sufijo_dev_o_test(): void
    {
        foreach (['ped_biblioteca', 'ped_biblioteca_copia', 'produccion'] as $base) {
            $this->assertSame(1, Artisan::call('e2e:sembrar', ['--base' => $base]), $base);
        }
        $this->assertSame(0, MongoPrueba::base()->selectCollection('usuarios')->countDocuments());
        $this->assertSame('ped_biblioteca_test', config('mongo.database'), 'no cambió de base al negarse');
    }

    public function test_crea_las_tres_cuentas_con_hash_y_es_idempotente(): void
    {
        $this->assertSame(0, Artisan::call('e2e:sembrar', ['--base' => 'ped_biblioteca_test']));
        $this->assertSame(0, Artisan::call('e2e:sembrar', ['--base' => 'ped_biblioteca_test']));

        $u = MongoPrueba::base()->selectCollection('usuarios');
        $this->assertSame(3, $u->countDocuments());
        $docente = $u->findOne(['correo' => 'docente@prueba.test']);
        $this->assertSame('docente', $docente->tipo_registro);
        $this->assertTrue(Contrasena::esHash($docente->password));
        $this->assertTrue(Contrasena::verificar('Clave-Docente-1', $docente->password));
    }
}
