import {http} from "./http_services";


// Usuarios: los componentes leen el formato [mensaje, 1] de los éxitos; los errores se rechazan (ver http_services.js).
const json = {headers: {'Content-Type': 'application/json'}};
const cliente = () => http();

export function registrar_docente($data) {
    return cliente().post('/api/v1/docentes', $data, json);
}

export function listarDocentes() {
    return http().get('/api/v1/docentes');
}

export function editar_docente($data) {
    return cliente().put('/api/v1/docentes/' + $data._id, $data, json);
}

// Contenido registrado. Los componentes leen `{mensaje, estado}` de los éxitos.
const archivo = {headers: {'Content-Type': 'multipart/form-data'}};
export function guardarDatosContenido($data) {
    return http().post('/api/v1/contenido', $data, archivo);
}

export function listarContenidoRegistrado() {
    return http().get('/api/v1/contenido');
}

export function editarDatosContenido($data) {
    // El formulario multipart solo viaja por POST: se simula PUT con _method.
    $data.append('_method', 'PUT');

    return http().post('/api/v1/contenido/' + $data.get('oid'), $data, archivo);
}

export function eliminarDatosContenido($data) {
    return http().delete('/api/v1/contenido/' + $data.get('oid'));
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

export function estadisticasUso(dias = 30) {
    return http().get('/api/v1/estadisticas/uso', {params: {dias}});
}

export function infoColegio() {
    return http().get('/api/v1/colegio');
}

export function editarInfoColegio($data) {
    // El formulario multipart solo viaja por POST: se simula PUT con _method.
    $data.append('_method', 'PUT');

    return cliente().post('/api/v1/colegio', $data, {headers: {'Content-Type': 'multipart/form-data'}});
}
