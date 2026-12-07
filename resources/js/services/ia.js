import { consultarAsistente as consultar } from './asistente';

// El asistente corre en el servidor (POST /api/v1/asistente): el navegador ya no habla con Ollama.
const token = () => decodeURIComponent((document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/) || [])[1] || '');

export function consultarAsistente(cuerpo, onTrozo) {
    return consultar({ fetchFn: (...a) => fetch(...a), token }, cuerpo, onTrozo);
}

export { ErrorAsistente } from './asistente';
