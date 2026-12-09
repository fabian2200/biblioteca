<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ForoRepositorio;
use App\Repositories\NotificacionRepositorio;
use App\Repositories\RespuestaRepositorio;
use App\Repositories\UsuarioRepositorio;
use App\Services\Concerns\MemorizaAutores;
use App\Support\Actor;
use App\Support\Cronologia;
use App\Support\HtmlSeguro;
use App\Support\Propiedad;
use MongoDB\BSON\ObjectId;

/**
 * Foros: el docente crea e invita, los inscritos responden. Autorización:
 * participan el profesor del foro, los estudiantes inscritos y los administradores;
 * gestionan el foro su profesor y los administradores.
 */
class ForoService
{
    use MemorizaAutores;

    public function __construct(
        private ForoRepositorio $foros,
        private RespuestaRepositorio $respuestas,
        private NotificacionRepositorio $notificaciones,
        private UsuarioRepositorio $usuarios
    ) {}

    // ---- Autorización ----

    private function cargar(string $id, string $campo = 'id'): object
    {
        return $this->foros->porId($id, $campo) ?? throw new ErrorDeNegocio(404, 'Foro no encontrado');
    }

    private function foroDeComentario(string $idComentario, string $campo = 'id'): object
    {
        return $this->foros->deComentario(Propiedad::oid($idComentario, $campo)) ?? throw new ErrorDeNegocio(404, 'Foro no encontrado');
    }

    private function exigirParticipante(object $foro, Actor $actor): void
    {
        if ($actor->esAutorOAdmin($foro->id_profesor)) {
            return;
        }

        $inscritos = array_map('strval', iterator_to_array($foro->estudiantes ?? []));
        if ($actor->id === '' || ! in_array($actor->id, $inscritos, true)) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }
    }

    private function exigirProfesor(object $foro, Actor $actor): void
    {
        if (! $actor->esAutorOAdmin($foro->id_profesor)) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }
    }

    // ---- Foros ----

    /** @param string $tipo "estudiante" = los foros donde estoy inscrito; otro valor = los que creé como profesor */
    public function listar(Actor $actor, string $tipo): array
    {
        if ($tipo === 'estudiante') {
            $lista = Cronologia::masRecientesPrimero($this->foros->deEstudiante($actor->id));
            foreach ($lista as $foro) {
                $foro->profesor = $this->autor($foro->id_profesor);
            }

            return $lista;
        }

        $lista = Cronologia::masRecientesPrimero($this->foros->deProfesor($actor->id));
        foreach ($lista as $foro) {
            $foro->profesor = $this->autor($foro->id_profesor);
            $foro->lista_estudiantes = array_values(array_filter(array_map(
                fn ($id) => $this->autor($id),
                iterator_to_array($foro->estudiantes ?? [])
            )));
        }

        return $lista;
    }

    /** @param array<int, string> $ids estudiantes invitados (ids de usuario) */
    public function crear(Actor $actor, array $ids, string $titulo, string $descripcion, ?string $ruta, mixed $idContenido, ?string $tipoContenido): string
    {
        $titulo = HtmlSeguro::texto($titulo);
        $id = $this->foros->crear([
            'id_profesor' => new ObjectId($actor->id),
            'id_contenido' => $idContenido,
            'tipo_contenido' => $tipoContenido,
            'estudiantes' => array_values($ids),
            'titulo' => $titulo,
            'descripcion' => HtmlSeguro::enriquecido($descripcion),
            'ruta' => $ruta,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
            'comentarios' => [],
            'estado' => 'Abierto',
        ]);

        foreach ($ids as $idEstudiante) {
            $this->notificaciones->avisarEstudiante($actor->id, $idEstudiante, (string) $ruta, $titulo, 1, 'foro/'.$id);
        }

        return $id;
    }

    /** El foro con su profesor, sus comentarios (cada uno con autor y respuestas) y el contenido al que apunta. */
    public function ver(Actor $actor, string $id): object
    {
        $foro = $this->cargar($id);
        $this->exigirParticipante($foro, $actor);

        $foro->profesor = $this->autor($foro->id_profesor);
        $foro->comentarios = $this->comentariosCompletos($foro);
        $foro->contenido_html = $this->foros->contenidoDeRuta($foro->ruta ?? null);

        return $foro;
    }

    /** @return array<int, object> comentarios del foro, el más reciente primero */
    public function comentarios(Actor $actor, string $id): array
    {
        $foro = $this->cargar($id);
        $this->exigirParticipante($foro, $actor);

        return $this->comentariosCompletos($foro);
    }

    /** Huella estable de los comentarios y respuestas del foro (cambia al añadir, editar o borrar uno); exige poder verlo. */
    public function huella(Actor $actor, string $id): string
    {
        $foro = $this->cargar($id);
        $this->exigirParticipante($foro, $actor);

        $comentarios = iterator_to_array($foro->comentarios ?? []);
        $ids = array_map(fn ($c) => $c->_id, $comentarios);

        return md5(json_encode([$comentarios, $this->respuestas->huella($ids), $foro->estado ?? null]));
    }

    private function comentariosCompletos(object $foro): array
    {
        $comentarios = iterator_to_array($foro->comentarios ?? []);

        foreach ($comentarios as $comentario) {
            $comentario->usuario = $this->autor($comentario->id_usuario);
            $respuestas = Cronologia::masRecientesPrimero($this->respuestas->deComentario($comentario->_id));
            foreach ($respuestas as $respuesta) {
                $respuesta->usuario = $this->autor($respuesta->id_usuario);
            }
            $comentario->respuestas = $respuestas;
        }

        return array_values(Cronologia::masRecientesPrimero($comentarios));
    }

    /** Abierto ⇄ Cerrado. @return string el estado nuevo */
    public function cambiarEstado(Actor $actor, string $id, string $estadoActual): string
    {
        $this->exigirProfesor($this->cargar($id), $actor);
        $nuevo = $estadoActual === 'Abierto' ? 'Cerrado' : 'Abierto';
        $this->foros->actualizar($id, ['estado' => $nuevo]);

        return $nuevo;
    }

    /** Solo se pueden cambiar estos campos: nunca el dueño, el estado ni los comentarios. */
    public function editarInfo(Actor $actor, string $id, array $info): void
    {
        $this->exigirProfesor($this->cargar($id), $actor);

        $set = array_intersect_key($info, array_flip(['estudiantes', 'id_contenido', 'tipo_contenido', 'titulo', 'descripcion', 'ruta']));
        if (isset($set['estudiantes'])) {
            $valida = is_array($set['estudiantes']) && ! array_filter($set['estudiantes'], fn ($e) => ! is_string($e) || ! preg_match('/^[0-9a-f]{24}$/i', $e));
            if (! $valida) {
                throw new ErrorDeNegocio(422, 'El campo estudiantes debe ser una lista de identificadores.', ['campo' => 'estudiantes']);
            }
            $set['estudiantes'] = array_values($set['estudiantes']);
        }
        if (isset($set['titulo'])) {
            $set['titulo'] = HtmlSeguro::texto($set['titulo']);
        }
        if (isset($set['descripcion'])) {
            $set['descripcion'] = HtmlSeguro::enriquecido($set['descripcion']);
        }
        if ($set === []) {
            throw new ErrorDeNegocio(422, 'No hay campos válidos para modificar.', ['campo' => 'info_foro']);
        }

        $this->foros->actualizar($id, $set);
    }

    /**
     * Inscribe estudiantes que aún no están en el foro y les avisa.
     *
     * @param  array<int, array{id: string, nombre: string}>  $estudiantes
     * @return string informe en HTML (con los nombres escapados)
     */
    public function agregarEstudiantes(Actor $actor, string $id, array $estudiantes): string
    {
        $foro = $this->cargar($id);
        $this->exigirProfesor($foro, $actor);

        $inscritos = array_map('strval', iterator_to_array($foro->estudiantes ?? []));
        $informe = '';

        foreach ($estudiantes as $estudiante) {
            $nombre = e((string) $estudiante['nombre']);
            if (in_array($estudiante['id'], $inscritos, true)) {
                $informe .= "<p><i class='fas fa-times'></i> El estudiante: {$nombre} esta registrado en este foro </p>";

                continue;
            }

            $this->foros->agregarEstudiante($id, $estudiante['id']);
            $inscritos[] = $estudiante['id'];
            $this->notificaciones->avisarEstudiante($actor->id, $estudiante['id'], (string) ($foro->ruta ?? ''), (string) $foro->titulo, 1, 'foro/'.$id);
            $informe .= "<p><i class='fas fa-check'></i> El estudiante: {$nombre} fue agregado al foro  </p>";
        }

        return $informe;
    }

    // ---- Comentarios y respuestas ----

    public function responder(Actor $actor, string $idForo, string $html): void
    {
        $foro = $this->cargar($idForo);
        $this->exigirParticipante($foro, $actor);

        $this->foros->agregarComentario($idForo, [
            '_id' => new ObjectId,
            'id_usuario' => new ObjectId($actor->id),
            'respuesta' => HtmlSeguro::enriquecido($html),
            'likes' => 0,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
        ]);

        $this->notificaciones->avisarRespuesta(
            $foro->id_profesor,
            '<strong>'.$actor->nombre.'</strong> ha publicado una respuesta en el foro <strong>'.$foro->titulo.'</strong>',
            'foro/'.$idForo
        );
    }

    /** @return array{0: object, 1: object} [foro, comentario] */
    private function comentarioDe(string $idForo, string $idComentario): array
    {
        $foro = $this->cargar($idForo);
        $oid = Propiedad::oid($idComentario, 'idComentario');

        foreach ($foro->comentarios ?? [] as $comentario) {
            if ((string) $comentario['_id'] === (string) $oid) {
                return [$foro, $comentario];
            }
        }

        throw new ErrorDeNegocio(404, '¡ No se encontró la publicación o el comentario no existe!');
    }

    /** Solo su autor (o un administrador) reescribe una respuesta; el profesor solo puede moderarla. */
    public function editarComentario(Actor $actor, string $idForo, string $idComentario, string $texto): void
    {
        [, $comentario] = $this->comentarioDe($idForo, $idComentario);
        if (! $actor->esAutorOAdmin($comentario['id_usuario'] ?? null)) {
            throw new ErrorDeNegocio(403, 'Sin permiso');
        }

        $this->foros->reescribirComentario($idForo, $comentario['_id'], HtmlSeguro::enriquecido($texto));
    }

    /** La borra su autor, el profesor del foro o un administrador. */
    public function eliminarComentario(Actor $actor, string $idForo, string $idComentario): void
    {
        [$foro, $comentario] = $this->comentarioDe($idForo, $idComentario);
        if (! $actor->esAutorOAdmin($comentario['id_usuario'] ?? null)) {
            $this->exigirProfesor($foro, $actor);
        }

        $this->foros->quitarComentario($idForo, $comentario['_id']);
    }

    public function responderComentario(Actor $actor, string $idComentario, string $html): void
    {
        $this->exigirParticipante($this->foroDeComentario($idComentario), $actor);

        $this->respuestas->crear(Propiedad::oid($idComentario), $actor->id, HtmlSeguro::enriquecido($html));
    }

    /** La borra su autor, el profesor del foro o un administrador. */
    public function eliminarRespuesta(Actor $actor, string $idRespuesta): void
    {
        $respuesta = $this->respuestas->porId($idRespuesta) ?? throw new ErrorDeNegocio(404, 'Respuesta no encontrada');

        if (! $actor->esAutorOAdmin($respuesta->id_usuario)) {
            $this->exigirProfesor($this->foroDeComentario((string) $respuesta->id_comentario), $actor);
        }

        $this->respuestas->eliminar($idRespuesta);
    }
}
