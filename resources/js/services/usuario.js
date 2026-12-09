import {http} from "./http_services";
import {pinia} from "../pinia";
import {useSesion} from "../stores/sesion";

export function historial(texto) {
    return http().get('/api/v1/historial', {params: {texto}});
}

export function eliminar_historial(tipo) {
    return http().delete('/api/v1/historial', {params: {tipo}});
}

export function agregar_favorito($data) {
    return http().post(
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
    return http().get('/api/v1/favoritos/'+id);
}

export function eliminar_favorito(id) {
    return http().delete('/api/v1/favoritos/'+id);
}

export function buscarFavoritos(texto) {
    return http().get('/api/v1/favoritos', {params: {texto}});
}

export function misDatos() {
    return http().get('/api/v1/perfil');
}

export function editar_usuario_estudiante($data) {
    return http().put(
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
    return http().put(
        '/api/v1/perfil/password', 
        $data, 
        {
            headers: {
                'Content-Type': 'application/json'
            }
        }
    );
}

// La sesión se lee una vez por carga de página y se comparte (store `sesion`); los componentes siguen leyendo respuesta.data.
export function getSessionData() {
    return useSesion(pinia).cargar().then(data => ({data}));
}

export function filtrarEstudiantes(grado, grupo, jornada) {
    return http().get('/api/v1/compartir/estudiantes', {params: {grado, grupo, jornada}});
}

export function compartirContenido($data) {
    return http().post(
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
    return http().get('/api/v1/recomendaciones/enviadas', {params: {texto}});
}

export function recomendacionesEstudiante(texto) {
    return http().get('/api/v1/recomendaciones/recibidas', {params: {texto}});
}


export function verificarLogin() {
    // 1 si hay sesión iniciada, 0 si no (los componentes leen respuesta.data)
    return useSesion(pinia).cargar().then(data => ({data: data.id != null ? 1 : 0}));
}

export function crearForo($data) {
    return http().post(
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
    return http().post('/api/v1/apuntes', $data, {headers: {'Content-Type': 'application/json'}});
}

export function listarApuntes() {
    return http().get('/api/v1/apuntes');
}

export function eliminarApunte(id) {
    return http().delete('/api/v1/apuntes/'+id);
}

export function estadoTarea(id) {
    return http().get('/api/v1/tareas/' + id);
}

export function exportarApuntesPDF($data) {
    return http().post(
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
    return http().delete('/api/v1/historial/busquedas', {data: $data, headers: {'Content-Type': 'application/json'}});
}

export function eliminarFavoritos($data) {
    return http().delete('/api/v1/favoritos', {data: $data, headers: {'Content-Type': 'application/json'}});
}
