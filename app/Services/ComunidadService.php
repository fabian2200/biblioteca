<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\NotificacionRepositorio;
use App\Repositories\PublicacionRepositorio;
use App\Repositories\RespuestaPublicacionRepositorio;
use App\Repositories\UsuarioRepositorio;
use App\Services\Concerns\MemorizaAutores;
use App\Support\Actor;
use App\Support\Cronologia;
use App\Support\HtmlSeguro;
use App\Support\Propiedad;
use App\Support\SubidaSegura;
use Illuminate\Http\UploadedFile;
use MongoDB\BSON\ObjectId;

/**
 * Comunidad: publicaciones con imagen opcional, comentarios, respuestas y "me gusta".
 * Editan lo suyo su autor y los administradores; quitan un comentario o respuesta también el dueño de la publicación.
 */
class ComunidadService
{
    use MemorizaAutores;

    public const POR_PAGINA = 5;

    private const EXTENSIONES_IMAGEN = ['png', 'jpg', 'jpeg', 'gif', 'webp'];

    public function __construct(
        private PublicacionRepositorio $publicaciones,
        private RespuestaPublicacionRepositorio $respuestas,
        private NotificacionRepositorio $notificaciones,
        private UsuarioRepositorio $usuarios
    ) {}

    // ---- Búsqueda y autorización ----

    private function cargar(string $id, string $campo = 'id'): object
    {
        return $this->publicaciones->porId($id, $campo) ?? throw new ErrorDeNegocio(404, 'Publicación no encontrada');
    }

    private function exigirAutorOAdmin(Actor $actor, mixed $idAutor): void
    {
        if (! $actor->esAutorOAdmin($idAutor)) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }
    }

    private function comentarioDe(object $publicacion, string $idComentario): object
    {
        Propiedad::oid($idComentario, 'idComentario');

        return $this->publicaciones->comentario($publicacion, $idComentario) ?? throw new ErrorDeNegocio(404, 'El comentario no existe');
    }

    private function avisar(Actor $actor, mixed $idDestino, string $idPublicacion, string $accion, int $tipo): void
    {
        $destino = (string) $idDestino;
        if ($destino !== '' && $destino !== $actor->id) {
            $this->notificaciones->avisarUsuario($destino, 'publicacion/'.$idPublicacion, '<strong>'.$actor->nombre.'</strong> '.$accion, $tipo);
        }
    }

    // ---- Publicaciones ----

    /** @return array<int, object> */
    public function listar(Actor $actor, int $pagina): array
    {
        $this->autores = [];

        return array_map(fn ($p) => $this->vista($p, $actor), $this->publicaciones->pagina($pagina, self::POR_PAGINA));
    }

    public function ver(Actor $actor, string $id): object
    {
        $this->autores = [];

        return $this->vista($this->cargar($id), $actor);
    }

    public function total(): int
    {
        return $this->publicaciones->total();
    }

    public function crear(Actor $actor, string $detalle, ?UploadedFile $imagen): void
    {
        $nombre = $imagen !== null ? SubidaSegura::guardar($imagen, 'imagenes_comunidad', self::EXTENSIONES_IMAGEN, 10240) : '';
        $this->publicaciones->crear($actor->id, HtmlSeguro::texto($detalle), $nombre);
    }

    /** Sin imagen nueva se quita la imagen (el editor reenvía la actual si se conserva). */
    public function editar(Actor $actor, string $id, string $detalle, ?UploadedFile $imagen): void
    {
        $publicacion = $this->cargar($id);
        $this->exigirAutorOAdmin($actor, $publicacion->id_usuario);

        $nombre = $imagen !== null ? SubidaSegura::guardar($imagen, 'imagenes_comunidad', self::EXTENSIONES_IMAGEN, 10240) : '';
        $this->publicaciones->editar($id, HtmlSeguro::texto($detalle), $nombre);
    }

    public function eliminar(Actor $actor, string $id): void
    {
        $publicacion = $this->cargar($id);
        $this->exigirAutorOAdmin($actor, $publicacion->id_usuario);
        $this->publicaciones->eliminar($id);
        // Sin la publicación, sus respuestas y los avisos que llevaban a ella no tienen a dónde apuntar.
        $this->respuestas->borrarDePublicacion($id);
        $this->notificaciones->borrarPorRuta('publicacion/'.$id);
    }

    public function meGusta(Actor $actor, string $id): void
    {
        $publicacion = $this->cargar($id);

        if ($this->publicaciones->alternarMeGusta($id, $actor->id)) {
            $this->avisar($actor, $publicacion->id_usuario, $id, 'ha indicado que le gusta tu publicación', 2);
        }
    }

    // ---- Comentarios ----

    public function comentar(Actor $actor, string $id, string $texto): void
    {
        $publicacion = $this->cargar($id);

        $ahora = new \DateTime('now', new \DateTimeZone('America/Bogota'));
        $this->publicaciones->agregarComentario($id, [
            '_id' => new ObjectId,
            'id_usuario' => new ObjectId($actor->id),
            'comentarioTexto' => HtmlSeguro::texto($texto),
            'likes' => [],
            'fecha' => $ahora->format('d/m/Y'),
            'horas' => $ahora->format('H:i:s'),
        ]);
        $this->usuarios->sumarComentarios($actor->id, 1);
        $this->avisar($actor, $publicacion->id_usuario, $id, 'ha comentado tu publicación', 3);
    }

    public function editarComentario(Actor $actor, string $id, string $idComentario, string $texto): void
    {
        $comentario = $this->comentarioDe($this->cargar($id), $idComentario);
        $this->exigirAutorOAdmin($actor, $comentario['id_usuario'] ?? null);

        $this->publicaciones->reescribirComentario($id, $comentario['_id'], HtmlSeguro::texto($texto));
    }

    /** La borra su autor, el dueño de la publicación o un administrador. */
    public function eliminarComentario(Actor $actor, string $id, string $idComentario): void
    {
        $publicacion = $this->cargar($id);
        $comentario = $this->comentarioDe($publicacion, $idComentario);

        if (! $actor->esAutorOAdmin($comentario['id_usuario'] ?? null)) {
            $this->exigirAutorOAdmin($actor, $publicacion->id_usuario);
        }

        if ($this->publicaciones->quitarComentario($id, $comentario['_id']) > 0) {
            $this->usuarios->sumarComentarios($comentario['id_usuario'] ?? '', -1);
            $this->respuestas->borrarDeComentario((string) $comentario['_id']);
        }
    }

    public function meGustaComentario(Actor $actor, string $id, string $idComentario): void
    {
        $publicacion = $this->cargar($id);
        $comentario = $this->comentarioDe($publicacion, $idComentario);

        $antes = in_array($actor->id, array_map('strval', iterator_to_array($comentario['likes'] ?? [])), true);
        if ($this->publicaciones->alternarMeGustaComentario($id, $comentario['_id'], $actor->id, $antes)) {
            $this->avisar($actor, $comentario['id_usuario'] ?? '', $id, 'ha indicado que le gusta tu comentario', 2);
        }
    }

    // ---- Respuestas a comentarios ----

    public function responder(Actor $actor, string $id, string $idComentario, string $texto): void
    {
        $comentario = $this->comentarioDe($this->cargar($id), $idComentario);

        $this->respuestas->crear($actor->id, $idComentario, $id, HtmlSeguro::texto($texto));
        $this->avisar($actor, $comentario['id_usuario'] ?? '', $id, 'ha respondido tu comentario', 3);
    }

    public function editarRespuesta(Actor $actor, string $idRespuesta, string $texto): void
    {
        $respuesta = $this->respuestas->porId($idRespuesta) ?? throw new ErrorDeNegocio(404, 'Respuesta no encontrada');
        $this->exigirAutorOAdmin($actor, $respuesta->id_usuario);

        $this->respuestas->reescribir($idRespuesta, HtmlSeguro::texto($texto));
    }

    /** La borra su autor, el dueño de la publicación que la contiene o un administrador. */
    public function eliminarRespuesta(Actor $actor, string $idRespuesta): void
    {
        $respuesta = $this->respuestas->porId($idRespuesta) ?? throw new ErrorDeNegocio(404, 'Respuesta no encontrada');

        if (! $actor->esAutorOAdmin($respuesta->id_usuario)) {
            $idPublicacion = (string) ($respuesta->idPublicacion ?? '');
            $publicacion = preg_match('/^[0-9a-f]{24}$/i', $idPublicacion) ? $this->publicaciones->porId($idPublicacion) : null;
            $this->exigirAutorOAdmin($actor, $publicacion->id_usuario ?? null);
        }

        $this->respuestas->eliminar($idRespuesta);
    }

    // ---- Miembros ----

    /** Los 6 miembros más activos (publicaciones + comentarios), solo datos públicos. */
    public function masActivos(): array
    {
        return $this->usuarios->masActivos($this->publicaciones->conteoPorUsuario(), 6);
    }

    // ---- Presentación ----

    /** La publicación con su autor, comentarios (con autor, respuestas y fechas legibles) y quién le dio "me gusta". */
    private function vista(object $publicacion, Actor $actor): object
    {
        $likes = array_map('strval', iterator_to_array($publicacion->likes ?? []));
        $publicacion->like = in_array($actor->id, $likes, true);
        $publicacion->usuario = $this->autor($publicacion->id_usuario);
        $publicacion->fecha_formateada = self::fecha($publicacion->fecha ?? '', $publicacion->horas ?? '');
        if (isset($publicacion->editado)) {
            $publicacion->fecha_formateada_edicion = self::fecha($publicacion->fecha_edicion ?? '', $publicacion->horas_edicion ?? '');
        }

        $comentarios = Cronologia::masRecientesPrimero(iterator_to_array($publicacion->comentarios ?? []));
        // Una sola consulta con todas las respuestas de la publicación (antes, una por comentario).
        $respuestasPorComentario = $this->respuestas->deComentarios(array_map(fn ($c) => (string) $c->_id, $comentarios));
        foreach ($comentarios as $comentario) {
            $comentario->usuario = $this->autor($comentario->id_usuario);
            $comentario->fechaFormateada = self::haceCuanto($comentario['fecha'] ?? '', $comentario['horas'] ?? '');
            $comentario->like_usuario = in_array($actor->id, array_map('strval', iterator_to_array($comentario->likes ?? [])), true) ? 1 : 0;

            $respuestas = Cronologia::masRecientesPrimero($respuestasPorComentario[(string) $comentario->_id] ?? []);
            foreach ($respuestas as $respuesta) {
                $respuesta->usuario = $this->autor($respuesta->id_usuario);
            }
            $comentario->respuestas_comentario = $respuestas;
        }
        $publicacion->comentarios = array_values($comentarios);

        $publicacion->usuarios_likes = '';
        foreach ($likes as $idLike) {
            $quien = $this->autor($idLike);
            $publicacion->usuarios_likes .= '<i style="font-size: 8px" class="fas fa-dot-circle"></i> '.e($quien->nombre ?? '').'<br>';
        }

        return $publicacion;
    }

    private static function fecha(string $fecha, string $horas): string
    {
        $f = \DateTime::createFromFormat('d/m/Y H:i:s', $fecha.' '.$horas, new \DateTimeZone('America/Bogota'));

        return $f ? $f->format('d M, Y \a\ \l\a\s g.i A') : '';
    }

    private static function haceCuanto(string $fecha, string $horas): string
    {
        $zona = new \DateTimeZone('America/Bogota');
        $f = \DateTime::createFromFormat('d/m/Y H:i:s', $fecha.' '.$horas, $zona);
        if (! $f) {
            return '';
        }

        $diferencia = (new \DateTime('now', $zona))->getTimestamp() - $f->getTimestamp();

        return match (true) {
            $diferencia < 60 => 'Hace un momento',
            $diferencia < 3600 => 'Hace '.round($diferencia / 60).' minuto(s)',
            $diferencia < 86400 => 'Hace '.round($diferencia / 3600).' horas',
            $diferencia < 1296000 => 'Hace '.round($diferencia / 86400).' días',
            default => $f->format('d M, Y \a \l\a\s h:i A'),
        };
    }
}
