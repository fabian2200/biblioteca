import { http } from "./http_services";
import axios from 'axios';

// Consulta pública del catálogo. Los filtros ('no' = sin filtro) y el texto viajan como parámetros, sin armar la URL a mano.
const filtros = ($texto, $tipo, $pagina, $grado, $asignatura) => ({texto: $texto, tipo: $tipo, pagina: $pagina, asignatura: $asignatura, grado: $grado});

export function busqueda($texto, $tipo, $pagina, $grado = 'no', $asignatura = 'no') {
    return http().get('/api/v1/busqueda', {params: filtros($texto, $tipo, $pagina, $grado, $asignatura)});
}

export function busquedaContenido($id, $tipo) {
    return http().get('/api/v1/contenido/' + encodeURIComponent($tipo) + '/' + encodeURIComponent($id));
}

export function paginacion($texto, $tipo, $pagina, $grado = 'no', $asignatura = 'no') {
    return http().get('/api/v1/busqueda/total', {params: filtros($texto, $tipo, $pagina, $grado, $asignatura)});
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

export async function corregirCadena(textoOriginal) {

    //return http().get('/api/corregir-cadena?cadena=' + textoOriginal);

    try {
        const respuesta = await axios.post((process.env.MIX_CORRECTOR_URL || 'http://192.168.1.80:9000') + '/corregir', {
            texto: textoOriginal
        }, { timeout: 3000 });

        if (respuesta.data.texto_corregido !== textoOriginal) {
            console.log("Texto Corregido:", respuesta.data.texto_corregido);
            return {
                data: {
                    cadena: respuesta.data.texto_corregido,
                    corregido: true,
                    success: true
                }
            }
        } else {
            console.log("Texto Original es el mismo que el corregido:", textoOriginal);
            return {
                data: {
                    cadena: textoOriginal,
                    corregido: false,
                    success: true
                }
            }
        }
    } catch (error) {
        console.error("Corrector no disponible, se usa el texto original:", error);
        return {
            data: {
                cadena: textoOriginal,
                corregido: false,
                success: true
            }
        }
    }
}
