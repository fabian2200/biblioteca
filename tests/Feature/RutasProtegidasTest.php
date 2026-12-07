<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class RutasProtegidasTest extends TestCase
{
    use UsaMongoDePrueba;

    /** Rutas de /api que se pueden usar sin sesión (el sitio permite consultar sin iniciar sesión). */
    private const PUBLICAS = [
        'api/check-connection',
    ];

    /** @return array<int, \Illuminate\Routing\Route> */
    private static function rutasApi(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn ($r) => str_starts_with($r->uri(), 'api/') && ! str_starts_with($r->uri(), 'api/v1/') // /api/v1 lo vigila ContratoApiTest
        ));
    }

    private function sesion(string $rol): array
    {
        $u = MongoPrueba::sembrarUsuarios()[$rol];

        return ['id' => (string) $u['_id'], 'logueado' => 'ok', 'tipo_registro' => $rol];
    }

    private function llamar(string $metodo, string $uri, ?array $sesion = null)
    {
        $t = $sesion ? $this->withSession($sesion) : $this;

        return $t->json($metodo, $uri);
    }

    public function test_guardia_toda_ruta_api_esta_clasificada(): void
    {
        $sinClasificar = [];
        foreach (self::rutasApi() as $ruta) {
            $mw = $ruta->gatherMiddleware();
            $protegida = (bool) array_filter($mw, fn ($m) => is_string($m) && ($m === 'autenticado' || str_starts_with($m, 'rol:') || str_starts_with($m, 'auth:')));
            if (! $protegida && ! in_array($ruta->uri(), self::PUBLICAS, true)) {
                $sinClasificar[] = $ruta->uri();
            }
        }

        $this->assertSame([], $sinClasificar, 'Rutas sin clasificar: '.implode(', ', $sinClasificar));
    }

    public function test_las_rutas_publicas_declaradas_existen(): void
    {
        $uris = array_map(fn ($r) => $r->uri(), self::rutasApi());
        $this->assertSame([], array_values(array_diff(
            self::PUBLICAS,
            $uris
        )));
    }

    public function test_anonimo_recibe_401_en_rutas_no_publicas(): void
    {
        $fallos = [];
        foreach (self::rutasApi() as $ruta) {
            if (in_array($ruta->uri(), self::PUBLICAS, true)) {
                continue;
            }
            $r = $this->llamar($ruta->methods()[0], '/'.$ruta->uri());
            if ($r->getStatusCode() !== 401) {
                $fallos[] = $ruta->methods()[0].' '.$ruta->uri().' → '.$r->getStatusCode();
            }
        }

        $this->assertSame([], $fallos, implode('
', $fallos));
    }

    public function test_docente_pasa_en_sus_rutas(): void
    {
        $s = $this->sesion('docente');

        $this->llamar('GET', '/api/v1/compartir/estudiantes?grado=6&grupo=A&jornada=x', $s)->assertOk();
    }

    public function test_administrador_pasa_los_filtros_de_rol(): void
    {
        $this->llamar('GET', '/api/v1/docentes', $this->sesion('administrador'))->assertOk();
    }

    public function test_rutas_publicas_siguen_abiertas(): void
    {
        foreach (['/api/v1/busqueda?texto=x', '/api/v1/colegio', '/api/v1/sesion', '/api/v1/salud', '/api/check-connection'] as $uri) {
            $this->getJson($uri)->assertOk();
        }
    }

    public function test_no_quedan_rutas_api_sin_version(): void
    {
        // Lo único que sigue fuera de /api/v1: la comprobación de conexión.
        $permitidas = self::PUBLICAS;

        $sobran = array_values(array_diff(array_map(fn ($r) => $r->uri(), self::rutasApi()), $permitidas));

        $this->assertSame([], $sobran, 'Rutas /api sin versión: '.implode(', ', $sobran));
    }
}
