import { http } from "./http_services";
import axios from 'axios';
import { crearCorrector } from './corrector';

// Consulta pública del catálogo. Los filtros ('no' = sin filtro) y el texto viajan como parámetros, sin armar la URL a mano.
const filtros = ($texto, $tipo, $pagina, $grado, $asignatura) => ({texto: $texto, tipo: $tipo, pagina: $pagina, asignatura: $asignatura, grado: $grado});

// `opciones` admite `signal` (AbortController) y `silencioso` (el error lo muestra quien llama, sin toast).
const cliente = ({silencioso = false, ...config} = {}) => ({cliente: http({silencioso}), config});

export function busqueda($texto, $tipo, $pagina, $grado = 'no', $asignatura = 'no', opciones = {}) {
    const {cliente: c, config} = cliente(opciones);
    return c.get('/api/v1/busqueda', {params: filtros($texto, $tipo, $pagina, $grado, $asignatura), ...config});
}

export function busquedaContenido($id, $tipo) {
    return http().get('/api/v1/contenido/' + encodeURIComponent($tipo) + '/' + encodeURIComponent($id));
}

export function paginacion($texto, $tipo, $pagina, $grado = 'no', $asignatura = 'no', opciones = {}) {
    const {cliente: c, config} = cliente(opciones);
    return c.get('/api/v1/busqueda/total', {params: filtros($texto, $tipo, $pagina, $grado, $asignatura), ...config});
}

export function paginacionMultimedia($texto, $tipo, $pagina, $grado = 'no', $asignatura = 'no') {
    return http().get('/api/v1/busqueda/total', {params: filtros($texto, $tipo, $pagina, $grado, $asignatura)});
}

export function verificarConexion() {
    return http().get('/api/check-connection');
}

export function buscarApuntes($id, $tipo) {
    return http().get('/api/v1/apuntes/contenido/' + encodeURIComponent($tipo) + '/' + encodeURIComponent($id));
}

// Servicio externo anterior (se mantiene como respaldo mientras el corrector integrado no se valide en producción).
async function corregirConServicioExterno(textoOriginal) {
    try {
        const respuesta = await axios.post((import.meta.env.VITE_CORRECTOR_URL || 'http://192.168.1.80:9000') + '/corregir', {
            texto: textoOriginal
        }, { timeout: 3000 });

        if (respuesta.data.texto_corregido !== textoOriginal) {
            return { data: { cadena: respuesta.data.texto_corregido, corregido: true, success: true } };
        }

        return { data: { cadena: textoOriginal, corregido: false, success: true } };
    } catch (error) {
        return { data: { cadena: textoOriginal, corregido: false, success: true } };
    }
}

// Primero POST /api/v1/corregir (CORRECTOR_INTERNO=true); si responde 404 o falla, el servicio externo.
export const corregirCadena = crearCorrector({
    interno: async (texto) => (await http({ silencioso: true }).post('/api/v1/corregir', { texto })).data,
    externo: corregirConServicioExterno,
});
