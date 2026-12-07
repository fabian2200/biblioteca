import {http} from "./http_services";

// Todas las llamadas usan { compat: true }: un rechazo 4xx llega como [detalle, 0] (ver http_services.js).
const json = {headers: {'Content-Type': 'application/json'}};

export function foros(tipo) {
    return http({compat: true}).get('/api/v1/foros', {params: {tipo}});
}

export function foro(id) {
    return http({compat: true}).get('/api/v1/foros/' + id);
}

export function guardarRespuesta($data) {
    return http({compat: true}).post('/api/v1/foros/' + $data.id_foro + '/comentarios', {respuesta: $data.respuesta}, json);
}

export function guardarRespuestaComentario($data) {
    return http({compat: true}).post('/api/v1/comentarios/' + $data.id_comentario + '/respuestas', {respuesta: $data.respuesta}, json);
}

export function eliminarRespuestaComentario(id) {
    return http({compat: true}).delete('/api/v1/respuestas/' + id);
}

// Agrega estudiantes a un foro: {id_foro, ids: [{id, nombre}]}
export function editarForo($data) {
    return http({compat: true}).post('/api/v1/foros/' + $data.id_foro + '/estudiantes', {ids: $data.ids}, json);
}

export function cambiarEstadoForo(id, estado) {
    return http({compat: true}).patch('/api/v1/foros/' + id + '/estado', {estado_actual: estado}, json);
}

export function comentariosForos(id) {
    return http({compat: true}).get('/api/v1/foros/' + id + '/comentarios');
}

// {id_foro_editar, info_foro: {...campos}}
export function editarInfoForo($data) {
    return http({compat: true}).put('/api/v1/foros/' + $data.id_foro_editar, $data.info_foro, json);
}

export function eliminarRespuestaForo(id, id_foro) {
    return http({compat: true}).delete('/api/v1/foros/' + id_foro + '/comentarios/' + id);
}

// {id_foro, id, comentarioTexto}
export function editarRespuesta($data) {
    return http({compat: true}).put('/api/v1/foros/' + $data.id_foro + '/comentarios/' + $data.id, {comentarioTexto: $data.comentarioTexto}, json);
}
