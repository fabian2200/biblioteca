import {http} from "./http_services";

// Todas las llamadas usan { compat: true }: un rechazo 4xx llega como [detalle, 0] (ver http_services.js).
const json = {headers: {'Content-Type': 'application/json'}};
const archivo = {headers: {'Content-Type': 'multipart/form-data'}};
const cliente = () => http({compat: true});

export function guardarPublicacion($data) {
    return cliente().post('/api/v1/publicaciones', $data, archivo);
}

export function listarPublicaciones(pagina_comentarios) {
    return cliente().get('/api/v1/publicaciones', {params: {pagina: pagina_comentarios}});
}

export function registrarComentarioPost($data) {
    return cliente().post('/api/v1/publicaciones/' + $data.idPost + '/comentarios', {comentarioTexto: $data.comentarioTexto}, json);
}

export function eliminarRespuestaComentario(id_publicacion, id_comentario) {
    return cliente().delete('/api/v1/publicaciones/' + id_publicacion + '/comentarios/' + id_comentario);
}

export function listarUsuariosComunidad() {
    return cliente().get('/api/v1/comunidad/usuarios');
}

export function editarPublicacion($data) {
    // El formulario multipart solo viaja por POST: se simula PUT con _method.
    $data.append('_method', 'PUT');

    return cliente().post('/api/v1/publicaciones/' + $data.get('id_publicacion'), $data, archivo);
}

export function EliminarPost(id_publicacion) {
    return cliente().delete('/api/v1/publicaciones/' + id_publicacion);
}

export function meGustaPost($data) {
    return cliente().post('/api/v1/publicaciones/' + $data.id_publicacion + '/me-gusta');
}

export function infoPost(id_publicacion) {
    return cliente().get('/api/v1/publicaciones/' + id_publicacion);
}

export function listarPublicacionPorID(id_publicacion) {
    return infoPost(id_publicacion);
}

export function obtenerNumeroPublicaciones() {
    return cliente().get('/api/v1/comunidad/total');
}

export function meGustaComentario($data) {
    return cliente().post('/api/v1/publicaciones/' + $data.id_publicacion + '/comentarios/' + $data.id_comentario + '/me-gusta');
}

export function registrarRespuestaComentarioPost($data) {
    return cliente().post(
        '/api/v1/publicaciones/' + $data.idPublicacion + '/comentarios/' + $data.idComentario + '/respuestas',
        {comentarioTexto: $data.comentarioTexto},
        json
    );
}

export function eliminarRespuesta(id_respuesta) {
    return cliente().delete('/api/v1/comunidad/respuestas/' + id_respuesta);
}

export function editarRespuestaComentario($data) {
    // idComentario es aquí el id de la respuesta.
    return cliente().put('/api/v1/comunidad/respuestas/' + $data.idComentario, {comentarioTexto: $data.comentarioTexto}, json);
}

export function editarComentario($data) {
    return cliente().put('/api/v1/publicaciones/' + $data.idPublicacion + '/comentarios/' + $data.idComentario, {comentarioTexto: $data.comentarioTexto}, json);
}
