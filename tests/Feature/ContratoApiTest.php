<?php

namespace Tests\Feature;

use Illuminate\Routing\Route as Ruta;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

/** Guardias del contrato de /api/v1: documentado, con nombres únicos y clasificado por perfil. */
class ContratoApiTest extends TestCase
{
    /** Rutas /api/v1 que se pueden usar sin sesión (cada módulo migrado añade las suyas aquí). */
    private const PUBLICAS = [
        'GET api/v1/salud',
        'POST api/v1/sesion', 'GET api/v1/sesion', 'DELETE api/v1/sesion', 'POST api/v1/registro',
        'GET api/v1/busqueda', 'GET api/v1/busqueda/total', 'GET api/v1/busqueda/imagen/{id}', 'POST api/v1/corregir', 'GET api/v1/mentefactos', 'GET api/v1/contenido/{tipo}/{id}', 'GET api/v1/colegio',
    ];

    /** @return array<int, Ruta> */
    private static function rutasV1(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn (Ruta $r) => str_starts_with($r->uri(), 'api/v1/')
        ));
    }

    /** @return array<string, true> "VERBO /ruta" documentado en openapi.yaml */
    private static function documentadas(): array
    {
        $contrato = Yaml::parseFile(base_path('docs/api/openapi.yaml'));
        $resultado = [];
        foreach ($contrato['paths'] ?? [] as $ruta => $operaciones) {
            foreach (array_keys($operaciones) as $verbo) {
                if (in_array($verbo, ['get', 'post', 'put', 'patch', 'delete'], true)) {
                    $resultado[strtoupper($verbo).' '.$ruta] = true;
                }
            }
        }

        return $resultado;
    }

    public function test_el_contrato_es_openapi_3_1_con_la_cabecera_minima(): void
    {
        $contrato = Yaml::parseFile(base_path('docs/api/openapi.yaml'));

        $this->assertStringStartsWith('3.1', (string) $contrato['openapi']);
        $this->assertNotEmpty($contrato['info']['title']);
        $this->assertSame('/api/v1', $contrato['servers'][0]['url']);
        $this->assertArrayHasKey('Problema', $contrato['components']['schemas']);
    }

    public function test_toda_ruta_v1_esta_documentada_y_viceversa(): void
    {
        $reales = [];
        foreach (self::rutasV1() as $ruta) {
            foreach (array_diff($ruta->methods(), ['HEAD']) as $verbo) {
                $reales[$verbo.' /'.substr($ruta->uri(), strlen('api/v1/'))] = true;
            }
        }
        $documentadas = self::documentadas();

        $this->assertSame([], array_keys(array_diff_key($reales, $documentadas)), 'Rutas sin documentar en docs/api/openapi.yaml');
        $this->assertSame([], array_keys(array_diff_key($documentadas, $reales)), 'Operaciones documentadas que no existen');
    }

    public function test_los_nombres_de_ruta_v1_son_unicos_y_siguen_el_patron(): void
    {
        $nombres = [];
        foreach (self::rutasV1() as $ruta) {
            $nombre = $ruta->getName();
            $this->assertNotNull($nombre, 'Ruta sin nombre: '.$ruta->uri());
            $this->assertMatchesRegularExpression('/^v1\.[a-z0-9_]+(\.[a-z0-9_]+)*$/', $nombre, 'Nombre fuera del patrón v1.<módulo>.<acción>: '.$nombre);
            $nombres[] = $nombre;
        }

        $this->assertSame([], array_keys(array_filter(array_count_values($nombres), fn ($n) => $n > 1)), 'Nombres de ruta repetidos');
    }

    public function test_toda_ruta_v1_esta_clasificada_por_perfil_o_es_publica(): void
    {
        $sinClasificar = [];
        foreach (self::rutasV1() as $ruta) {
            foreach (array_diff($ruta->methods(), ['HEAD']) as $verbo) {
                $clave = $verbo.' '.$ruta->uri();
                $protegida = (bool) array_filter($ruta->gatherMiddleware(), fn ($m) => is_string($m) && ($m === 'autenticado' || str_starts_with($m, 'rol:')));
                if (! $protegida && ! in_array($clave, self::PUBLICAS, true)) {
                    $sinClasificar[] = $clave;
                }
            }
        }

        $this->assertSame([], $sinClasificar, 'Rutas /api/v1 sin clasificar: '.implode(', ', $sinClasificar));
    }
}
