<?php

namespace Tests\Unit;

use App\Support\Contrasena;
use Tests\TestCase;

class ContrasenaTest extends TestCase
{
    public function test_hacer_produce_hashes_distintos_y_reconocibles(): void
    {
        $a = Contrasena::hacer('Clave-1');
        $b = Contrasena::hacer('Clave-1');

        $this->assertNotSame($a, $b);
        $this->assertTrue(Contrasena::esHash($a));
        $this->assertFalse(Contrasena::esHash('Clave-1'));
    }

    public function test_verificar_con_hash_y_con_texto_antiguo(): void
    {
        $this->assertTrue(Contrasena::verificar('Clave-1', Contrasena::hacer('Clave-1')));
        $this->assertFalse(Contrasena::verificar('otra', Contrasena::hacer('Clave-1')));
        $this->assertTrue(Contrasena::verificar('Clave-1', 'Clave-1'));
        $this->assertFalse(Contrasena::verificar('otra', 'Clave-1'));
        $this->assertTrue(Contrasena::verificar('Contraseña-ñ-€', 'Contraseña-ñ-€'));
    }

    public function test_valores_raros_nunca_verifican(): void
    {
        $this->assertFalse(Contrasena::verificar('', ''));
        $this->assertFalse(Contrasena::verificar('x', null));
        $this->assertFalse(Contrasena::verificar('x', ['a']));
        $this->assertFalse(Contrasena::verificar('', Contrasena::hacer('Clave-1')));
    }

    public function test_clave_antigua_con_prefijo_de_bcrypt_se_compara_como_texto(): void
    {
        $this->assertFalse(Contrasena::esHash('$2y$no-es-un-hash'));
        $this->assertTrue(Contrasena::verificar('$2y$no-es-un-hash', '$2y$no-es-un-hash'));
    }

    public function test_necesita_actualizar(): void
    {
        $this->assertTrue(Contrasena::necesitaActualizar('texto'));
        $this->assertTrue(Contrasena::necesitaActualizar(null));
        $this->assertFalse(Contrasena::necesitaActualizar(Contrasena::hacer('Clave-1')));
    }
}
