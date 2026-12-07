// Cliente del asistente de IA (POST /api/v1/asistente, respuesta NDJSON). Sin dependencias del navegador para poder probarlo con node --test.

export class ErrorAsistente extends Error {
    constructor(mensaje, estado = 0) {
        super(mensaje);
        this.mensaje = mensaje;
        this.estado = estado;
    }
}

const POR_ESTADO = {
    401: 'Inicia sesión para usar el asistente.',
    404: 'El asistente no está disponible.',
    419: 'Tu sesión caducó. Recarga la página e inténtalo de nuevo.',
    429: 'Hiciste muchas preguntas seguidas. Espera un minuto e inténtalo de nuevo.',
};
const GENERICO = 'El asistente no está disponible en este momento.';

async function mensajeDeError(respuesta) {
    try {
        const d = await respuesta.json();
        const primero = d.errores && Object.values(d.errores)[0];
        const texto = d.detail || d.mensaje || (Array.isArray(primero) ? primero[0] : primero);
        if (texto) return texto;
    } catch (e) { /* cuerpo no JSON: se usa el mensaje por estado */ }

    return POR_ESTADO[respuesta.status] || GENERICO;
}

/**
 * @param {{fetchFn: Function, token: () => string}} deps
 * @param {{tipo: string, id: number|string, mensaje: string, historial?: Array}} cuerpo
 * @param {(texto: string) => void} onTrozo recibe cada trozo de la respuesta (HTML sin sanear: quien lo pinta debe sanearlo)
 * @returns {Promise<void>} termina al llegar {"fin": true}; rechaza con ErrorAsistente en cualquier otro caso
 */
export async function consultarAsistente({ fetchFn, token }, cuerpo, onTrozo) {
    let respuesta;
    try {
        respuesta = await fetchFn('/api/v1/asistente', {
            method: 'POST',
            credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', Accept: 'application/x-ndjson, application/json', 'X-XSRF-TOKEN': token() },
            body: JSON.stringify(cuerpo),
        });
    } catch (e) {
        throw new ErrorAsistente('No hay conexión con el servidor. Revisa tu internet e inténtalo de nuevo.');
    }

    if (!respuesta.ok) throw new ErrorAsistente(await mensajeDeError(respuesta), respuesta.status);

    const lector = respuesta.body.getReader();
    const decodificador = new TextDecoder('utf-8');
    let pendiente = '';
    let terminado = false;

    const procesar = (linea) => {
        if (linea.trim() === '') return;
        let evento;
        try { evento = JSON.parse(linea); } catch (e) { throw new ErrorAsistente(GENERICO); }
        if (typeof evento.texto === 'string') onTrozo(evento.texto);
        if (evento.error) throw new ErrorAsistente(String(evento.error));
        if (evento.fin) terminado = true;
    };

    try {
        for (;;) {
            const { done, value } = await lector.read();
            if (done) break;
            pendiente += decodificador.decode(value, { stream: true });
            let i;
            while ((i = pendiente.indexOf('\n')) !== -1) {
                procesar(pendiente.slice(0, i));
                pendiente = pendiente.slice(i + 1);
            }
        }
        procesar(pendiente);
    } catch (e) {
        if (e instanceof ErrorAsistente) throw e;
        throw new ErrorAsistente('La respuesta se cortó. Inténtalo de nuevo.');
    }

    if (!terminado) throw new ErrorAsistente('La respuesta se cortó. Inténtalo de nuevo.');
}
