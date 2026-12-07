import axios from 'axios';

/**
 * Cliente HTTP de la API.
 * - baseURL vacío = mismo origen que la página (necesario para que axios envíe el token CSRF);
 *   para cambiar el host: MIX_API_URL en .env.
 * - { compat: true }: para componentes que aún leen el formato antiguo [mensaje, 0]. Un error 4xx
 *   `application/problem+json` (RFC 9457) se entrega como respuesta normal `[detail, 0]`. Los 5xx y los
 *   fallos de red se rechazan como siempre. Se retira en la Fase 6, cuando los componentes lean el error.
 */
export function http({ compat = false } = {}) {
    const cliente = axios.create({
        baseURL: process.env.MIX_API_URL || ''
    });

    if (compat) {
        cliente.interceptors.response.use(
            respuesta => respuesta,
            error => {
                const r = error.response;
                const esProblema = r && r.status >= 400 && r.status < 500
                    && String(r.headers && r.headers['content-type']).startsWith('application/problem+json');

                return esProblema ? Promise.resolve({ ...r, data: [r.data.detail, 0] }) : Promise.reject(error);
            }
        );
    }

    return cliente;
}
