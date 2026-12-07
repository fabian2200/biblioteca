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

    private const ADMIN = [
        'api/bajar-peso', 'api/copiar', 'api/crear-tabla-contenido', 'api/migrar-videos', 'api/migrar-metafactos',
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
            array_merge(self::PUBLICAS, self::ADMIN),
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

    public function test_estudiante_recibe_403_en_rutas_de_docente_y_administrador(): void
    {
        $s = $this->sesion('estudiante');

        foreach (self::ADMIN as $uri) {
            $metodo = collect(self::rutasApi())->first(fn ($r) => $r->uri() === $uri)->methods()[0];
            $this->llamar($metodo, '/'.$uri, $s)->assertStatus(403);
        }
    }

    public function test_docente_recibe_403_en_rutas_de_administrador_y_no_en_las_suyas(): void
    {
        $s = $this->sesion('docente');

        foreach (self::ADMIN as $uri) {
            $metodo = collect(self::rutasApi())->first(fn ($r) => $r->uri() === $uri)->methods()[0];
            $this->llamar($metodo, '/'.$uri, $s)->assertStatus(403);
        }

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
        // Lo único que sigue fuera de /api/v1: la comprobación de conexión y el mantenimiento diferido.
        $permitidas = array_merge(self::PUBLICAS, self::ADMIN, [
            'api/diccionario', 'api/limpiar-palabras', 'api/agregar-tildes', 'api/insertar-palabras', 'api/insertar-imagenes',
            'api/insertar-palabras-bd', 'api/limpiar-bd', 'api/insertar-palabras-tilde-bd',
        ]);

        $sobran = array_values(array_diff(array_map(fn ($r) => $r->uri(), self::rutasApi()), $permitidas));

        $this->assertSame([], $sobran, 'Rutas /api sin versión: '.implode(', ', $sobran));
    }
}
