// Novedades en el navegador (N5): SSE si el servidor lo ofrece y, si no, sondeo adaptativo con ETag.
// Sin dependencias del navegador (todo entra por `Dependencias`) para poder probarlo con node --test.

export interface Resumen {
    huella: string;
    notificaciones: { pendientes: number; ultima: string | null };
    comunidad: number;
    actividad: number;
    foro: { id: string; huella: string } | null;
}

interface FuenteEventos {
    close(): void;
    addEventListener(nombre: string, fn: (evento: { data: string }) => void): void;
    onerror: ((evento?: unknown) => void) | null;
}

export interface Dependencias {
    fetchFn: (url: string, opciones?: { credentials?: RequestCredentials; headers?: Record<string, string> }) => Promise<{ status: number; ok: boolean; headers: { get(nombre: string): string | null }; json(): Promise<unknown> }>;
    programar: (fn: () => unknown, ms: number) => unknown;
    cancelar: (temporizador: unknown) => void;
    visible: () => boolean;
    sesionConSse: () => boolean;
    crearEventSource?: (url: string) => FuenteEventos;
    escucharVisibilidad: (cb: (visible: boolean) => void) => void;
}

export interface OpcionesSuscripcion {
    foro?: string;
}

const MINIMO = 10_000;
const MAXIMO = 60_000;
const FACTOR = 1.5;
const ERRORES_SSE = 2;

interface Canal {
    clave: string;
    urlSondeo: string;
    urlEventos: string;
    oyentes: Set<(resumen: Resumen) => void>;
    ultima: Resumen | null;
    detenido: boolean;
    temporizador: unknown;
    intervalo: number;
    etag: string | null;
    enVuelo: boolean;
    fuente: FuenteEventos | null;
    errores: number;
    enSondeo: boolean;
}

export function crearTiempoReal(deps: Dependencias) {
    const canales = new Map<string, Canal>();

    const avisar = (canal: Canal, resumen: Resumen): void => {
        if (canal.ultima && canal.ultima.huella === resumen.huella) return;
        canal.ultima = resumen;
        canal.oyentes.forEach((fn) => fn(resumen));
    };

    const programar = (canal: Canal): void => {
        deps.cancelar(canal.temporizador);
        if (!canal.detenido) canal.temporizador = deps.programar(() => consultar(canal), canal.intervalo);
    };

    const crecer = (canal: Canal): void => {
        canal.intervalo = Math.min(MAXIMO, Math.round(canal.intervalo * FACTOR));
    };

    async function consultar(canal: Canal): Promise<void> {
        if (canal.detenido || canal.enVuelo) return;
        if (!deps.visible()) {
            programar(canal);
            return;
        }
        canal.enVuelo = true;
        try {
            const respuesta = await deps.fetchFn(canal.urlSondeo, {
                credentials: 'same-origin',
                headers: { Accept: 'application/json', ...(canal.etag ? { 'If-None-Match': canal.etag } : {}) },
            });
            if ([401, 403, 404, 422].includes(respuesta.status)) {
                detener(canal);
                return;
            }
            if (respuesta.status === 304 || !respuesta.ok) {
                crecer(canal);
            } else {
                const resumen = (await respuesta.json()) as Resumen;
                canal.etag = respuesta.headers.get('ETag');
                const cambio = !canal.ultima || canal.ultima.huella !== resumen.huella;
                if (cambio) canal.intervalo = MINIMO;
                else crecer(canal);
                avisar(canal, resumen);
            }
        } catch (error) {
            crecer(canal);
        } finally {
            canal.enVuelo = false;
        }
        if (!canal.detenido) programar(canal);
    }

    function iniciarSondeo(canal: Canal): void {
        canal.enSondeo = true;
        canal.intervalo = MINIMO;
        canal.etag = null;
        void consultar(canal);
    }

    function abrirFuente(canal: Canal): void {
        const fuente = deps.crearEventSource!(canal.urlEventos);
        canal.fuente = fuente;
        fuente.addEventListener('novedades', (evento) => {
            canal.errores = 0;
            avisar(canal, JSON.parse(evento.data) as Resumen);
        });
        fuente.onerror = () => {
            canal.errores++;
            // Un error tras recibir datos es el fin normal de la ventana (el navegador se reconecta); dos seguidos, no hay SSE.
            if (canal.errores >= ERRORES_SSE) {
                fuente.close();
                canal.fuente = null;
                iniciarSondeo(canal);
            }
        };
    }

    function detener(canal: Canal): void {
        canal.detenido = true;
        deps.cancelar(canal.temporizador);
        canal.fuente?.close();
        canal.fuente = null;
        canales.delete(canal.clave);
    }

    deps.escucharVisibilidad((visible) => {
        canales.forEach((canal) => {
            if (canal.detenido) return;
            if (canal.enSondeo) {
                if (visible) {
                    canal.intervalo = MINIMO;
                    deps.cancelar(canal.temporizador);
                    void consultar(canal);
                }
            } else if (!visible) {
                canal.fuente?.close();
                canal.fuente = null;
            } else if (!canal.fuente) {
                canal.errores = 0;
                abrirFuente(canal);
            }
        });
    });

    return {
        /** Avisa con el resumen (el primero y cada vez que cambia). Devuelve la función para cancelar. */
        suscribir(opciones: OpcionesSuscripcion, alCambiar: (resumen: Resumen) => void): () => void {
            const consulta = opciones.foro ? `?foro=${encodeURIComponent(opciones.foro)}` : '';
            const clave = consulta;
            let canal = canales.get(clave);
            if (!canal) {
                canal = {
                    clave, urlSondeo: `/api/v1/novedades${consulta}`, urlEventos: `/api/v1/eventos${consulta}`, oyentes: new Set(), ultima: null,
                    detenido: false, temporizador: null, intervalo: MINIMO, etag: null, enVuelo: false, fuente: null, errores: 0, enSondeo: false,
                };
                canales.set(clave, canal);
                oyentesNuevos(canal, alCambiar);
                if (deps.sesionConSse() && deps.crearEventSource) {
                    if (deps.visible()) abrirFuente(canal);
                } else {
                    iniciarSondeo(canal);
                }
            } else {
                oyentesNuevos(canal, alCambiar);
                if (canal.ultima) alCambiar(canal.ultima);
            }
            const propio = canal;

            return () => {
                propio.oyentes.delete(alCambiar);
                if (propio.oyentes.size === 0) detener(propio);
            };
        },
    };

    function oyentesNuevos(canal: Canal, fn: (resumen: Resumen) => void): void {
        canal.oyentes.add(fn);
    }
}

/** Instancia del navegador: `fetch`, temporizadores, `EventSource` y la visibilidad de la pestaña. */
export function tiempoRealDelNavegador(sesionConSse: () => boolean) {
    return crearTiempoReal({
        fetchFn: (url, opciones) => fetch(url, opciones),
        programar: (fn, ms) => setTimeout(fn, ms),
        cancelar: (t) => clearTimeout(t as ReturnType<typeof setTimeout>),
        visible: () => document.visibilityState === 'visible',
        sesionConSse,
        crearEventSource: typeof EventSource === 'undefined' ? undefined : (url) => new EventSource(url, { withCredentials: true }) as unknown as FuenteEventos,
        escucharVisibilidad: (cb) => document.addEventListener('visibilitychange', () => cb(document.visibilityState === 'visible')),
    });
}
