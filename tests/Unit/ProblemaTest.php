<?php

namespace Tests\Unit;

use App\Exceptions\ErrorDeNegocio;
use App\Support\Problema;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Tests\TestCase;

class ProblemaTest extends TestCase
{
    public function test_de_construye_el_cuerpo_rfc_9457(): void
    {
        $r = Problema::de(404, 'No existe', ['campo' => 'id']);

        $this->assertInstanceOf(JsonResponse::class, $r);
        $this->assertSame(404, $r->getStatusCode());
        $this->assertStringStartsWith('application/problem+json', $r->headers->get('Content-Type'));
        $cuerpo = $r->getData(true);
        $this->assertSame('about:blank', $cuerpo['type']);
        $this->assertSame('No encontrado', $cuerpo['title']);
        $this->assertSame(404, $cuerpo['status']);
        $this->assertSame('No existe', $cuerpo['detail']);
        $this->assertSame('id', $cuerpo['campo']);
    }

    public function test_titulos_en_espanol_para_los_estados_usados(): void
    {
        foreach ([401 => 'No autenticado', 403 => 'Prohibido', 405 => 'Método no permitido', 419 => 'Sesión caducada', 422 => 'Datos no válidos', 429 => 'Demasiadas solicitudes', 500 => 'Error interno'] as $estado => $titulo) {
            $this->assertSame($titulo, Problema::de($estado, 'x')->getData(true)['title']);
        }
    }

    public function test_desde_excepcion_de_validacion(): void
    {
        $r = Problema::desdeExcepcion(ValidationException::withMessages(['correo' => ['El correo es obligatorio.']]));

        $cuerpo = $r->getData(true);
        $this->assertSame(422, $r->getStatusCode());
        $this->assertSame('El correo es obligatorio.', $cuerpo['detail']);
        $this->assertSame('correo', $cuerpo['campo']);
        $this->assertSame(['correo' => ['El correo es obligatorio.']], $cuerpo['errores']);
    }

    public function test_desde_error_de_negocio(): void
    {
        $r = Problema::desdeExcepcion(new ErrorDeNegocio(409, 'Duplicado', ['campo' => 'correo']));

        $this->assertSame(409, $r->getStatusCode());
        $this->assertEquals(['campo' => 'correo', 'detail' => 'Duplicado'], array_intersect_key($r->getData(true), array_flip(['campo', 'detail'])));
    }

    public function test_desde_excepcion_http_conserva_el_estado(): void
    {
        $this->assertSame(404, Problema::desdeExcepcion(new NotFoundHttpException)->getStatusCode());
    }

    public function test_el_500_no_filtra_el_mensaje_sin_debug(): void
    {
        config(['app.debug' => false]);
        $cuerpo = Problema::desdeExcepcion(new \RuntimeException('Mongo: password=secreto'))->getData(true);

        $this->assertSame(500, $cuerpo['status']);
        $this->assertStringNotContainsString('secreto', json_encode($cuerpo));
        $this->assertArrayNotHasKey('trace', $cuerpo);
    }

    public function test_convierte_una_respuesta_json_antigua_de_error(): void
    {
        $r = Problema::desdeRespuesta(new JsonResponse(['mensaje' => 'Sin permiso', 'campo' => 'x'], 403));

        $cuerpo = $r->getData(true);
        $this->assertSame(403, $r->getStatusCode());
        $this->assertSame('Sin permiso', $cuerpo['detail']);
        $this->assertSame('x', $cuerpo['campo']);
        $this->assertStringStartsWith('application/problem+json', $r->headers->get('Content-Type'));
    }
}
