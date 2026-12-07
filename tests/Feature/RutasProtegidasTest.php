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
        'api/check-connection', 'api/busqueda', 'api/paginacion', 'api/paginacion-multimedia',
        'api/busqueda-contenido', 'api/busqueda-apunte', 'api/login', 'api/registrar', 'api/cerrar-sesion',
        'api/session-data', 'api/verificarLogin', 'api/info-colegio', 'api/corregir-cadena', 'api/listar-mentafactos',
    ];

    private const DOCENTE_ADMIN = [
        'api/guardar-contenido', 'api/editar-contenido', 'api/eliminar-contenido', 'api/listar-contenido-registrado',
        'api/corregir-texto', 'api/crear-foro', 'api/editar-foro', 'api/cambiar-estado', 'api/editar-info-foro',
        'api/compartir-contenido', 'api/estudiantes-compartir', 'api/recomendaciones-docente',
    ];

    private const ADMIN = [
        'api/registro-docente', 'api/listar-docentes', 'api/editar-docente', 'api/listar-estudiantes',
        'api/registro-estudiante', 'api/editar-estudiante', 'api/datosDashboard', 'api/estadisticaData',
        'api/editar-info-colegio',
    ];

    /** @return array<int, \Illuminate\Routing\Route> */
    private static function rutasApi(): array
    {
        return array_values(array_filter(
            Route::getRoutes()->getRoutes(),
            fn ($r) => str_starts_with($r->uri(), 'api/')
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
            array_merge(self::PUBLICAS, self::DOCENTE_ADMIN, self::ADMIN),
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

        $this->assertSame([], $fallos, implode("
", $fallos));
    }

    public function test_estudiante_recibe_403_en_rutas_de_docente_y_administrador(): void
    {
        $s = $this->sesion('estudiante');

        foreach (array_merge(self::DOCENTE_ADMIN, self::ADMIN) as $uri) {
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

        $this->llamar('GET', '/api/estudiantes-compartir?grado=6&grupo=A&jornada=x', $s)->assertOk();
    }

    public function test_administrador_pasa_los_filtros_de_rol(): void
    {
        $this->llamar('GET', '/api/listar-docentes', $this->sesion('administrador'))->assertOk();
    }

    public function test_rutas_publicas_siguen_abiertas(): void
    {
        foreach (['/api/busqueda', '/api/info-colegio', '/api/session-data', '/api/verificarLogin', '/api/check-connection'] as $uri) {
            $this->getJson($uri)->assertOk();
        }
    }

    public function test_registro_publico_siempre_crea_estudiantes(): void
    {
        $this->postJson('/api/registrar', [
            'nombre' => 'Intruso', 'sexo' => 'M', 'grado' => '6', 'grupo' => 'A', 'jornada' => 'x',
            'tipo_registro' => 'administrador', 'correo' => 'intruso@prueba.test', 'password' => 'x', 'imagen' => '',
        ])->assertOk();

        $doc = MongoPrueba::base()->selectCollection('usuarios')->findOne(['correo' => 'intruso@prueba.test']);
        $this->assertSame('estudiante', $doc->tipo_registro);
        $this->assertSame('estudiante', session('tipo_registro'));
    }
}
