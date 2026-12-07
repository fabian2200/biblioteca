import axios from 'axios';

/**
 * Cliente HTTP de la API v1.
 * - baseURL vacío = mismo origen que la página (necesario para que axios envíe el token CSRF);
 *   para cambiar el host: VITE_API_URL en .env.
 * - Un error 4xx/5xx se rechaza siempre. `error.problema` trae el cuerpo `application/problem+json`
 *   (RFC 9457: `detail`, `campo`, `errores`) y `error.mensaje` el texto para el usuario.
 * - Salvo `silencioso: true` (o un 401, que ya redirige al inicio), el propio cliente avisa con un toast;
 *   `error.notificado` evita avisar dos veces.
 * - 419 (token CSRF caduco, p. ej. tras cerrar e iniciar sesión sin recargar): pide un token nuevo y reintenta una vez.
 */
const CONEXION = 'No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.';
const GENERICO = 'Ocurrió un error inesperado. Inténtalo de nuevo.';

export function mensajeDe(error, defecto = GENERICO) {
    if (!error) return defecto;
    if (error.mensaje) return error.mensaje;
    const r = error.response;
    if (!r) return error.request ? CONEXION : (error.message || defecto);
    const d = r.data;
    if (d && typeof d === 'object' && !Array.isArray(d)) {
        const primero = d.errores && Object.values(d.errores)[0];
        return d.detail || d.mensaje || (Array.isArray(primero) ? primero[0] : primero) || defecto;
    }
    if (Array.isArray(d) && typeof d[0] === 'string') return d[0];
    return r.status >= 500 ? 'Error del servidor. Inténtalo más tarde.' : defecto;
}

function avisar(texto) {
    if (typeof window !== 'undefined' && window.toastr) {
        window.toastr.error(texto);
    }
}

export function http({ silencioso = false } = {}) {
    const cliente = axios.create({
        baseURL: import.meta.env.VITE_API_URL || ''
    });

    cliente.interceptors.response.use(
        respuesta => respuesta,
        async error => {
            const config = error.config;
            const r = error.response;

            if (r && r.status === 419 && config && !config._reintentado) {
                config._reintentado = true;
                await axios.get('/api/v1/sesion', { baseURL: cliente.defaults.baseURL });

                return cliente.request(config);
            }

            const esProblema = r && String(r.headers && r.headers['content-type']).startsWith('application/problem+json');
            error.problema = esProblema ? r.data : null;
            error.mensaje = mensajeDe(error);

            if (!silencioso && !(r && r.status === 401)) {
                error.notificado = true;
                avisar(error.mensaje);
            }

            return Promise.reject(error);
        }
    );

    return cliente;
}
