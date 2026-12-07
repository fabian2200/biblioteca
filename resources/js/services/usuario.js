import {http} from "./http_services";

export function historial(texto) {
    return http({compat: true}).get('/api/v1/historial', {params: {texto}});
}

export function eliminar_historial(tipo) {
    return http({compat: true}).delete('/api/v1/historial', {params: {tipo}});
}

export function agregar_favorito($data) {
    return http({compat: true}).post(
        '/api/v1/favoritos', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

export function verificar_favorito(id) {
    return http({compat: true}).get('/api/v1/favoritos/'+id);
}

export function eliminar_favorito(id) {
    return http({compat: true}).delete('/api/v1/favoritos/'+id);
}

export function buscarFavoritos(texto) {
    return http({compat: true}).get('/api/v1/favoritos', {params: {texto}});
}

export function misDatos() {
    return http().get('/api/v1/perfil');
}

export function editar_usuario_estudiante($data) {
    return http({ compat: true }).put(
        '/api/v1/perfil', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

export function cambiar_password($data) {
    return http({ compat: true }).put(
        '/api/v1/perfil/password', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

export function getSessionData() {
    return http().get('/api/v1/sesion');
}

export function filtrarEstudiantes(grado, grupo, jornada) {
    return http({compat: true}).get('/api/v1/compartir/estudiantes', {params: {grado, grupo, jornada}});
}

export function compartirContenido($data) {
    return http({compat: true}).post(
        '/api/v1/compartir', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}


export function recomendacionesDocente(texto) {
    return http({compat: true}).get('/api/v1/recomendaciones/enviadas', {params: {texto}});
}

export function recomendacionesEstudiante(texto) {
    return http({compat: true}).get('/api/v1/recomendaciones/recibidas', {params: {texto}});
}


export function verificarLogin() {
    // 1 si hay sesión iniciada, 0 si no (los componentes leen respuesta.data)
    return http().get('/api/v1/sesion').then(r => ({ ...r, data: r.data.id != null ? 1 : 0 }));
}

export function crearForo($data) {
    return http({compat: true}).post(
        '/api/v1/foros', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

export function guardarSeleccion($data) {
    // El componente espera {mensaje, estado}: un rechazo del servidor (p. ej. el límite de apuntes) llega como [detalle, 0].
    return http({compat: true}).post('/api/v1/apuntes', $data, {headers: {'Content-Type': 'application/json'}})
        .then(r => Array.isArray(r.data) ? {...r, data: {mensaje: r.data[0], estado: 0}} : r);
}

export function listarApuntes() {
    return http({compat: true}).get('/api/v1/apuntes');
}

export function eliminarApunte(id) {
    return http({compat: true}).delete('/api/v1/apuntes/'+id);
}

export function exportarApuntesPDF($data) {
    return http({compat: true}).post(
        '/api/v1/apuntes/pdf',  
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

export function borrar_busquedas_seleccionadas($data) {
    return http({compat: true}).delete('/api/v1/historial/busquedas', {data: $data, headers: {'Content-Type': 'application/json'}});
}

export function eliminarFavoritos($data) {
    return http({compat: true}).delete('/api/v1/favoritos', {data: $data, headers: {'Content-Type': 'application/json'}});
}
