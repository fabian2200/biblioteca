<?php

namespace Tests\Unit;

use App\Support\Propiedad;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Session;
use MongoDB\BSON\ObjectId;
use Tests\TestCase;

class PropiedadTest extends TestCase
{
    private function como(string $rol, string $id): void
    {
        Session::put('tipo_registro', $rol);
        Session::put('id', $id);
    }

    public function test_el_autor_si_otro_no_y_el_administrador_si(): void
    {
        $this->como('estudiante', 'aaa');
        $this->assertTrue(Propiedad::esAutorOAdmin('aaa'));
        $this->assertTrue(Propiedad::esAutorOAdmin(new ObjectId('507f1f77bcf86cd799439011')) === false);
        $this->assertFalse(Propiedad::esAutorOAdmin('bbb'));
        $this->assertFalse(Propiedad::esAutorOAdmin(null));

        $this->como('administrador', 'xxx');
        $this->assertTrue(Propiedad::esAutorOAdmin('bbb'));
    }

    public function test_compara_objectid_y_texto_de_la_sesion(): void
    {
        $oid = new ObjectId('507f1f77bcf86cd799439011');
        $this->como('estudiante', (string) $oid);
        $this->assertTrue(Propiedad::esAutorOAdmin($oid));
    }

    public function test_sin_sesion_nadie_es_autor(): void
    {
        $this->assertFalse(Propiedad::esAutorOAdmin(''));
        $this->assertFalse(Propiedad::esAutorOAdmin('aaa'));
    }

    public function test_exigir_lanza_403(): void
    {
        $this->como('estudiante', 'aaa');
        Propiedad::exigir('aaa');

        try {
            Propiedad::exigir('bbb');
            $this->fail('Debió lanzar 403');
        } catch (HttpResponseException $e) {
            $this->assertSame(403, $e->getResponse()->getStatusCode());
        }
    }

    public function test_oid_valida_el_formato(): void
    {
        $this->assertInstanceOf(ObjectId::class, Propiedad::oid('507f1f77bcf86cd799439011'));

        foreach (['zzz', '', ['x'], null, '507f1f77bcf86cd79943901'] as $malo) {
            try {
                Propiedad::oid($malo, 'id_publicacion');
                $this->fail('Debió rechazar '.json_encode($malo));
            } catch (HttpResponseException $e) {
                $this->assertSame(422, $e->getResponse()->getStatusCode());
                $this->assertSame('id_publicacion', json_decode($e->getResponse()->getContent(), true)['campo']);
            }
        }
    }

    public function test_exigir_dueno_no_admite_al_administrador(): void
    {
        $this->como('administrador', 'xxx');
        $this->assertFalse(Propiedad::esDueno('aaa'));
        $this->assertTrue(Propiedad::esDueno('xxx'));

        $this->expectException(HttpResponseException::class);
        Propiedad::exigirDueno('aaa');
    }
}
