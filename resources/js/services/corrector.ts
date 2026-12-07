// Corrección de consultas: primero el corrector integrado (POST /api/v1/corregir) y, si no está disponible,
// el servicio externo de siempre. Sin dependencias del navegador para poder probarlo con node --test.

/**
 * Texto con la mejor sugerencia de cada palabra que el servidor NO reemplazó (empate): alimenta «¿Quisiste decir…?».
 * Devuelve '' si no hay nada que sugerir.
 */
export interface Cambio {
    original: string;
    sugerencias?: string[];
    aplicado?: boolean;
}

export interface RespuestaInterna {
    texto_corregido: string;
    cambios: Cambio[];
}

export interface RespuestaCorreccion {
    data: { cadena: string; corregido: boolean; success: boolean; sugerido?: string };
}

export interface ServiciosCorrector {
    /** Rechaza con `error.response.status` (404 = corrector apagado). */
    interno: (texto: string) => Promise<RespuestaInterna>;
    /** Devuelve la forma de siempre {data: {cadena, corregido, success}}. */
    externo: (texto: string) => Promise<RespuestaCorreccion>;
}

export function sugerirTexto(textoCorregido: string, cambios?: Cambio[]): string {
    let texto = textoCorregido;
    let cursor = 0;
    let hubo = false;

    for (const cambio of cambios || []) {
        if (cambio.aplicado || !cambio.sugerencias || cambio.sugerencias.length === 0) continue;
        const i = texto.indexOf(cambio.original, cursor);
        if (i === -1) continue;
        texto = texto.slice(0, i) + cambio.sugerencias[0] + texto.slice(i + cambio.original.length);
        cursor = i + cambio.sugerencias[0].length;
        hubo = true;
    }

    return hubo ? texto : '';
}

export function crearCorrector({ interno, externo }: ServiciosCorrector): (texto: string) => Promise<RespuestaCorreccion> {
    let apagado = false; // un 404 (bandera apagada) no se vuelve a intentar mientras la página siga abierta

    return async function corregir(texto: string): Promise<RespuestaCorreccion> {
        if (!apagado) {
            try {
                const r = await interno(texto);
                const corregido = r.texto_corregido !== texto;
                const sugerido = sugerirTexto(r.texto_corregido, r.cambios);

                return { data: { cadena: r.texto_corregido, corregido, success: true, ...(sugerido ? { sugerido } : {}) } };
            } catch (error) {
                if ((error as { response?: { status?: number } } | null)?.response?.status === 404) apagado = true;
                // Cualquier fallo (404, 503 sin índice, 422, 429, red caída) cae al servicio externo.
            }
        }

        return externo(texto);
    };
}
