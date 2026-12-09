<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ContenidoRepositorio;
use App\Repositories\FavoritoRepositorio;
use App\Repositories\MultimediaRepositorio;
use App\Repositories\NotificacionRepositorio;
use App\Repositories\RecomendacionRepositorio;
use App\Support\Actor;
use App\Support\HtmlSeguro;
use App\Support\Propiedad;
use App\Support\SubidaSegura;
use HTMLPurifier;
use HTMLPurifier_Config;
use Illuminate\Http\UploadedFile;

/**
 * Contenido que registran docentes y administradores: texto (asignatura o módulo), videos y mentefactos.
 * Solo su autor (o un administrador) puede editarlo o borrarlo.
 */
class ContenidoService
{
    public function __construct(
        private ContenidoRepositorio $contenido,
        private MultimediaRepositorio $multimedia,
        private FavoritoRepositorio $favoritos,
        private RecomendacionRepositorio $recomendaciones,
        private NotificacionRepositorio $notificaciones,
        private TareasService $tareas,
    ) {}

    /** @return array<int, object> lo que registró el usuario, con `tipo_contenido_registrado` (Multimedia o Normal). */
    public function registrados(Actor $actor): array
    {
        $multimedia = $this->multimedia->deUsuario($actor->id);
        $enlazados = [];

        foreach ($multimedia as $item) {
            $item->tipo_contenido_registrado = 'Multimedia';
            if (($item->tipo_multimedia ?? '') === 'video') {
                $enlazados[] = (int) ($item->id_contenido ?? 0);
                $tipo = ($item->tipo_contenido ?? '') === 'asignatura' ? 'asignatura' : 'modulo';
                $item->cont_documento = $this->contenido->documentoPorContenido($tipo, (int) ($item->id_contenido ?? 0))->cont_documento ?? '';
            }
        }

        $normales = [];
        foreach (['asignatura' => 'asignatura', 'modulo' => 'modulo transversal'] as $tipo => $etiqueta) {
            foreach ($this->contenido->delUsuario($tipo, $actor->id, $enlazados) as $item) {
                $item->tipo_contenido_registrado = 'Normal';
                $item->tipo_contenido = $etiqueta;
                $item->tipo_multimedia = 'normal';
                $normales[] = $item;
            }
        }

        return array_merge($multimedia, $normales);
    }

    /** @param array<string, mixed> $datos tipo_subida, tipo_contenido, asignatura, grado, tema, contenido */
    public function crear(Actor $actor, array $datos, ?UploadedFile $archivo): void
    {
        $this->registrar($actor, $datos, $archivo);
    }

    /** Sustituye el contenido por uno nuevo con los datos recibidos (el anterior se borra al terminar bien). */
    public function editar(Actor $actor, string $oid, array $datos, ?UploadedFile $archivo): void
    {
        [$tipo, $doc] = $this->localizar($oid);
        $this->exigirAutoria($actor, $doc);

        $this->registrar($actor, $datos, $archivo);
        $this->borrar($tipo, $doc);
    }

    public function eliminar(Actor $actor, string $oid): void
    {
        [$tipo, $doc] = $this->localizar($oid);
        $this->exigirAutoria($actor, $doc);
        $this->borrar($tipo, $doc);
        if ($tipo !== 'multimedia') {
            $this->limpiarReferencias((int) $doc->id, $tipo === 'asignatura' ? 'N' : 'T');
        }
    }

    /**
     * Favoritos, recomendaciones y avisos que apuntaban al contenido borrado (se reconocen por su ruta contenido/{id}/{N|T}).
     * Al EDITAR no se limpian: la edición recrea el contenido y esas referencias son del usuario.
     */
    private function limpiarReferencias(int $id, string $tipo): void
    {
        $ruta = "contenido/$id/$tipo";
        $this->favoritos->borrarPorRuta($ruta);
        $this->recomendaciones->borrarPorRuta($ruta);
        $this->notificaciones->borrarPorRuta($ruta);
    }

    // ---- Interno ----

    /** @return array{0: string, 1: object} dónde vive el documento (multimedia, asignatura o modulo) y el documento. */
    private function localizar(string $oid): array
    {
        $id = Propiedad::oid($oid, 'id');

        if ($doc = $this->multimedia->porOid($id)) {
            return ['multimedia', $doc];
        }
        foreach (['asignatura', 'modulo'] as $tipo) {
            if ($doc = $this->contenido->documentoPorOid($tipo, $id)) {
                return [$tipo, $doc];
            }
        }

        throw new ErrorDeNegocio(404, 'Contenido no encontrado.');
    }

    private function exigirAutoria(Actor $actor, object $doc): void
    {
        if (! $actor->esAutorOAdmin($doc->id_usuario_registra ?? '')) {
            throw new ErrorDeNegocio(403, 'Solo su autor o un administrador puede modificar este contenido.');
        }
    }

    private function borrar(string $tipo, object $doc): void
    {
        if ($tipo === 'multimedia') {
            if (($doc->tipo_multimedia ?? '') === 'video') {
                $subida = ($doc->tipo_contenido ?? '') === 'asignatura' ? 'asignatura' : 'modulo';
                $this->contenido->borrarDocumentoPorContenido($subida, (int) ($doc->id_contenido ?? 0));
            }
            $this->multimedia->borrarPorOid($doc->_id);

            return;
        }

        $this->contenido->quitarDelIndice((int) $doc->id, $tipo === 'asignatura' ? 'N' : 'T');
        $this->contenido->borrarDocumentoPorOid($tipo, $doc->_id);
    }

    private function registrar(Actor $actor, array $datos, ?UploadedFile $archivo): void
    {
        // Único punto de entrada de altas y ediciones: el HTML se sanea aquí, antes de guardarlo o indexarlo.
        $datos['contenido'] = HtmlSeguro::contenido($datos['contenido'] ?? '');
        $subida = $datos['tipo_subida'] === 'asignatura' ? 'asignatura' : 'modulo';
        $base = [
            'tipo_contenido' => $datos['tipo_subida'],
            'asignatura' => $datos['asignatura'],
            'grado' => $datos['grado'],
            'tema' => $datos['tema'],
            'tema_sin_tilde' => $this->sinTildes($datos['tema']),
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
        ];

        switch ($datos['tipo_contenido']) {
            case 'normal':
                $numeros = $this->contenido->siguientesNumeros($subida);
                $this->guardarDocumento($actor, $subida, $datos, $numeros);
                $this->indexar($subida, $datos, $numeros);
                $this->pedirVectorizacion($actor);
                break;

            case 'metafacto':
                $ruta = SubidaSegura::guardar($archivo, 'metafactos', ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'], 10240);
                $this->multimedia->crear(['tipo_multimedia' => 'metafacto', 'ruta' => $ruta] + $base, $actor->id);
                break;

            case 'video':
                $numeros = $this->contenido->siguientesNumeros($subida);
                $ruta = SubidaSegura::guardar($archivo, 'videos', ['mp4', 'm4v', 'webm', 'ogg', 'mov'], 524288);
                $this->guardarDocumento($actor, $subida, $datos, $numeros);
                $this->multimedia->crear(['tipo_multimedia' => 'video', 'id_contenido' => (string) $numeros[1], 'ruta' => $ruta] + $base, $actor->id);
                break;
        }
    }

    /** N6: con segundo plano y un modelo de embeddings, deja pendiente (una sola vez) poner al día los vectores. */
    private function pedirVectorizacion(Actor $actor): void
    {
        if (config('tareas.segundo_plano') && (string) config('ia.modelo_embeddings') !== '') {
            $this->tareas->encolar('vectorizar', [], $actor->id, unica: true);
        }
    }

    /** @param array{0: int, 1: int} $numeros */
    private function guardarDocumento(Actor $actor, string $subida, array $datos, array $numeros): void
    {
        $this->contenido->crearDocumento($subida, [
            'id' => $numeros[0],
            'contenido' => $numeros[1],
            'titulo' => $datos['tema'],
            'cont_documento' => $datos['contenido'] ?? '',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
            'asignatura' => $datos['asignatura'],
            'grado' => $datos['grado'],
        ], $actor->id);
    }

    /** @param array{0: int, 1: int} $numeros */
    private function indexar(string $subida, array $datos, array $numeros): void
    {
        $html = (string) ($datos['contenido'] ?? '');

        $this->contenido->indexar([
            'id' => $this->contenido->siguienteIdIndice(),
            'id_contenido' => $numeros[0],
            'tipo_contenido' => $subida === 'asignatura' ? 'N' : 'T',
            'contenido_texto' => $this->textoBasico($html),
            'imagen' => $this->primeraImagen($html),
            'modulo' => 0,
            'titulo' => $datos['tema'],
            'grado' => $datos['grado'],
            'asignatura' => $datos['asignatura'],
        ]);
    }

    private function sinTildes(string $texto): string
    {
        return strtr($texto, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'Á' => 'A', 'É' => 'E', 'Í' => 'I', 'Ó' => 'O', 'Ú' => 'U']);
    }

    /** Texto para el índice: solo p, b, a e i. */
    private function textoBasico(string $html): string
    {
        $carpeta = storage_path('app/purifier');
        if (! is_dir($carpeta)) {
            @mkdir($carpeta, 0775, true);
        }

        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $carpeta);
        $config->set('HTML.Allowed', 'p,b,a[href],i');

        return (new HTMLPurifier($config))->purify($html);
    }

    private function primeraImagen(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        $imagenes = $dom->getElementsByTagName('img');

        return $imagenes->length > 0 ? $imagenes->item(0)->getAttribute('src') : '';
    }
}
