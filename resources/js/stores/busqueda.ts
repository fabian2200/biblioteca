import { defineStore } from 'pinia';
import { CacheBusqueda } from '../portada/busqueda.js';
import { useSesion } from './sesion.ts';

export type EstadoBusqueda = 'inactivo' | 'cargando' | 'listo' | 'error';

export interface Consulta { texto: string; tipo: string; pagina: number; grado: string; asignatura: string }
export interface Resultado {
    texto: string; corregido: boolean; sugerido: string; datos: any[];
    total: { numero_registros: number; paginas_consulta: number } | null; tiempo: number; desdeCache: boolean;
}
export interface Flujo { buscar(c: Consulta, o?: { signal?: AbortSignal }): Promise<Resultado> }

/** Caché de la sesión de navegación; se vacía al cambiar de usuario. */
export const cacheBusqueda = new CacheBusqueda();
let usuarioDeCache: string | null | undefined;

let flujo: Flujo | null = null;
/** Cambia el flujo (pruebas); null vuelve al real. */
export function configurarFlujo(f: Flujo | null): void { flujo = f; }

// El flujo real se importa al usarlo para que el store se pueda probar con node --test (http_services toca el navegador).
async function flujoActual(): Promise<Flujo> {
    if (flujo) return flujo;
    const [servicio, { crearFlujo }] = await Promise.all([import('../services/busqueda'), import('../services/busquedaFlujo.js')]);
    flujo = crearFlujo({
        busqueda: servicio.busqueda, total: servicio.paginacion, corregir: servicio.corregirCadena, cache: cacheBusqueda,
    }) as Flujo;
    return flujo;
}

let controlador: AbortController | null = null;
let temporizador: ReturnType<typeof setTimeout> | null = null;
const limpiarTope = () => { if (temporizador) clearTimeout(temporizador); temporizador = null; };
let turno = 0;

export const useBusqueda = defineStore('busqueda', {
    state: () => ({
        texto: '', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no',
        estado: 'inactivo' as EstadoBusqueda,
        datos: [] as any[], total: null as Resultado['total'], sugerido: '', corregido: false,
        tiempo: 0, error: '', agotado: false, desdeCache: false, cargandoMas: false, tiempoAgotado: false, errorMas: '',
    }),
    actions: {
        /** `topeMs`: pasado ese tiempo sin respuesta la búsqueda se cancela y queda en error (con «Reintentar»). */
        async buscar(consulta: Consulta, { topeMs = 8000 }: { topeMs?: number } = {}): Promise<void> {
            const usuario = useSesion().datos?.id?.$oid ?? null;
            if (usuarioDeCache !== undefined && usuarioDeCache !== usuario) cacheBusqueda.clear();
            usuarioDeCache = usuario;

            controlador?.abort();
            controlador = new AbortController();
            const mio = ++turno;
            Object.assign(this, { ...consulta, estado: 'cargando', error: '', agotado: false, cargandoMas: false, tiempoAgotado: false, errorMas: '' });
            limpiarTope();
            temporizador = setTimeout(() => { if (mio === turno) this.agotarTiempo(''); }, topeMs);
            try {
                const r = await (await flujoActual()).buscar(consulta, { signal: controlador.signal });
                if (mio !== turno) return;
                limpiarTope();
                Object.assign(this, {
                    estado: 'listo', texto: r.texto, datos: r.datos, total: r.total, sugerido: r.sugerido,
                    corregido: r.corregido, tiempo: r.tiempo, desdeCache: r.desdeCache,
                });
            } catch (e) {
                if (mio !== turno || (e as { name?: string })?.name === 'AbortError') return;
                limpiarTope();
                const err = e as { mensaje?: string; message?: string };
                Object.assign(this, { estado: 'error', error: err.mensaje || err.message || '', datos: [] });
            }
        },
        /** Imágenes y mentefactos: «Mostrar más». Agrega la página siguiente; [] marca el final. */
        async masResultados(): Promise<void> {
            if (this.agotado || this.cargandoMas || this.estado !== 'listo') return;
            const pagina = this.pagina + 1;
            const mio = turno;
            this.cargandoMas = true;
            this.errorMas = '';
            try {
                const r = await (await flujoActual()).buscar({ texto: this.texto, tipo: this.tipo, pagina, grado: this.grado, asignatura: this.asignatura });
                if (mio !== turno) return; // cambió la consulta o se cerró la hoja mientras llegaba
                if (r.datos.length === 0) { this.agotado = true; return; }
                this.datos = [...this.datos, ...r.datos];
                this.pagina = pagina;
            } catch (e) {
                if (mio !== turno) return;
                const err = e as { mensaje?: string; message?: string };
                this.errorMas = err.mensaje || err.message || 'x';
            } finally {
                if (mio === turno) this.cargandoMas = false;
            }
        },
        /** Pide en segundo plano (p. ej. la página siguiente) para que ya esté en caché; no toca el estado ni avisa de errores. */
        async precargar(consulta: Consulta): Promise<void> {
            try { await (await flujoActual()).buscar(consulta); } catch { /* es solo una optimización */ }
        },
        /** La espera superó el máximo: se cancela la petición y la hoja muestra el error con «Reintentar». */
        agotarTiempo(mensaje: string): void {
            limpiarTope();
            controlador?.abort();
            turno++;
            Object.assign(this, { estado: 'error', error: mensaje, datos: [], tiempoAgotado: true, cargandoMas: false });
        },
        cerrar(): void {
            limpiarTope();
            controlador?.abort();
            turno++;
            Object.assign(this, { estado: 'inactivo', datos: [], total: null, sugerido: '', error: '', agotado: false, cargandoMas: false, tiempoAgotado: false });
        },
        vaciarCache(): void { cacheBusqueda.clear(); },
    },
});
