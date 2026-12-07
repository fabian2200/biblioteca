<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class IdentificadoresInvalidosTest extends TestCase
{
    use UsaMongoDePrueba;

    private const PARAMETROS_ID = [
        'id', 'id_foro', 'id_publicacion', 'id_comentario', 'id_foro_editar', 'id_contenido', 'id_usuario',
        'idPost', 'idPublicacion', 'idComentario', 'id_respuesta', 'oid', '_id',
    ];

    /** Rutas que no reciben ids de la entrada, o que llaman a servicios externos / son mantenimiento. */
    private const EXCLUIDAS = [
        'api/busqueda', 'api/paginacion', 'api/busqueda-contenido', 'api/busqueda-apunte', 'api/paginacion-multimedia',
        'api/login', 'api/registrar', 'api/cerrar-sesion', 'api/check-connection', 'api/corregir-cadena',
        'api/pdf-apuntes', 'api/corregir-texto',
        // Diferidas a la Fase 5 (servicios): fallan por parámetros obligatorios ausentes (no por ids mal formados).
        'api/eliminar-favoritos', 'api/buscar-palabra-diccionario', 'api/compartir-contenido',
        'api/guardar-contenido', 'api/editar-contenido', 'api/editar-info-colegio',
        'api/bajar-peso', 'api/copiar', 'api/crear-tabla-contenido', 'api/migrar-videos', 'api/migrar-metafactos',
        'api/diccionario', 'api/limpiar-palabras', 'api/agregar-tildes', 'api/insertar-palabras', 'api/insertar-imagenes',
        'api/insertar-palabras-bd', 'api/limpiar-bd', 'api/insertar-palabras-tilde-bd',
    ];

    public function test_ids_mal_formados_no_dan_500(): void
    {
        $admin = MongoPrueba::sembrarUsuarios()['administrador'];
        $ids = array_fill_keys(self::PARAMETROS_ID, 'zzz');
        $fallos = [];

        foreach (Route::getRoutes() as $ruta) {
            $uri = $ruta->uri();
            if (! str_starts_with($uri, 'api/') || in_array($uri, self::EXCLUIDAS, true)) {
                continue;
            }

            foreach (array_diff($ruta->methods(), ['HEAD']) as $verbo) {
                $sesion = $this->withSession(MongoPrueba::sesion($admin, 'administrador'));
                $respuesta = $verbo === 'GET'
                    ? $sesion->getJson('/'.$uri.'?'.http_build_query($ids))
                    : $sesion->json($verbo, '/'.$uri, $ids);

                if ($respuesta->getStatusCode() >= 500) {
                    $fallos[] = $verbo.' '.$uri.' → '.$respuesta->getStatusCode();
                }
            }
        }

        $this->assertSame([], $fallos, "Rutas con 500 ante ids mal formados:\n".implode("\n", $fallos));
    }
}
