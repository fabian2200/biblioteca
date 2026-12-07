import {http} from "./http_services";


// Usuarios: los componentes leen el formato antiguo [mensaje, 0|1]; los 4xx llegan así gracias a compat.
const json = {headers: {'Content-Type': 'application/json'}};
const cliente = () => http({compat: true});

export function registrar_docente($data) {
    return cliente().post('/api/v1/docentes', $data, json);
}

export function listarDocentes() {
    return http().get('/api/v1/docentes');
}

export function editar_docente($data) {
    return cliente().put('/api/v1/docentes/' + $data._id, $data, json);
}

// Contenido registrado. Los componentes leen `{mensaje, estado}`: un rechazo 4xx se entrega con esa forma (estado 0).
const archivo = {headers: {'Content-Type': 'multipart/form-data'}};
const conEstado = promesa => promesa.then(respuesta => Array.isArray(respuesta.data)
    ? {...respuesta, data: {mensaje: respuesta.data[0], estado: 0}}
    : respuesta);

export function guardarDatosContenido($data) {
    return conEstado(http({compat: true}).post('/api/v1/contenido', $data, archivo));
}

export function listarContenidoRegistrado() {
    return http().get('/api/v1/contenido');
}

export function editarDatosContenido($data) {
    // El formulario multipart solo viaja por POST: se simula PUT con _method.
    $data.append('_method', 'PUT');

    return conEstado(http({compat: true}).post('/api/v1/contenido/' + $data.get('oid'), $data, archivo));
}

export function eliminarDatosContenido($data) {
    return conEstado(http({compat: true}).delete('/api/v1/contenido/' + $data.get('oid')));
}

export function listarEstudiantes() {
    return http().get('/api/v1/estudiantes');
}

export function registro_estudiante($data) {
    return cliente().post('/api/v1/estudiantes', $data, json);
}

export function editar_estudiante($data) {
    return cliente().put('/api/v1/estudiantes/' + $data._id, $data, json);
}

export function obtenerdatos() {
    return http().get('/api/v1/dashboard');
}

export function estadisticaData() {
    return http().get('/api/v1/estadisticas');
}

export function infoColegio() {
    return http().get('/api/v1/colegio');
}

export function editarInfoColegio($data) {
    // El formulario multipart solo viaja por POST: se simula PUT con _method.
    $data.append('_method', 'PUT');

    return cliente().post('/api/v1/colegio', $data, {headers: {'Content-Type': 'multipart/form-data'}});
}
