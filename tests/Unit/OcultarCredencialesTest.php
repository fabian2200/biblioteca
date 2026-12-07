<?php

namespace Tests\Unit;

use App\Http\Middleware\OcultarCredenciales;
use PHPUnit\Framework\TestCase;

class OcultarCredencialesTest extends TestCase
{
    private function limpiar(string $json): string
    {
        return json_encode(OcultarCredenciales::quitarClave(json_decode($json)), JSON_UNESCAPED_UNICODE);
    }

    public function test_quita_password_en_la_raiz(): void
    {
        $this->assertSame('{"nombre":"Ana"}', $this->limpiar('{"nombre":"Ana","password":"x"}'));
    }

    public function test_quita_password_anidado_y_en_listas(): void
    {
        $this->assertSame(
            '{"a":{"b":1},"lista":[{"n":"célula"},{"n":2}]}',
            $this->limpiar('{"a":{"password":"x","b":1},"lista":[{"password":"y","n":"célula"},{"n":2,"password":"z"}]}')
        );
    }

    public function test_conserva_objetos_vacios_y_arreglos_vacios(): void
    {
        $this->assertSame('{"a":{},"b":[]}', $this->limpiar('{"a":{},"b":[]}'));
    }

    public function test_un_dato_sin_password_queda_identico(): void
    {
        $json = '{"id":1,"texto":"Ñandú – célula","hijos":[{"x":null}]}';

        $this->assertSame($json, $this->limpiar($json));
    }

    public function test_conserva_el_mapa_de_errores_de_validacion(): void
    {
        $dato = json_decode('{"mensaje":"x","campo":"password","errores":{"password":["obligatorio"]},"usuario":{"password":"secreto"}}');

        $limpio = OcultarCredenciales::quitarClave($dato);

        $this->assertSame(['obligatorio'], $limpio->errores->password);
        $this->assertFalse(isset($limpio->usuario->password));
    }
}
