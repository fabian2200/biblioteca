import axios from 'axios';

export function http() {
    return axios.create({
        // Vacío = mismo origen que la página (necesario para que axios envíe el token CSRF). Cambiar el host: MIX_API_URL en .env
        baseURL: process.env.MIX_API_URL || ''
    });
}
