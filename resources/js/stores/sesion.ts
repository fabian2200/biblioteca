import { defineStore } from 'pinia';

/** Lo que responde GET /api/v1/sesion: `id` es null sin sesión abierta. */
export interface SesionDatos {
    id: { $oid: string } | null;
    nombre?: string;
    tipo_registro?: string;
    asistente?: boolean;
    [clave: string]: unknown;
}

type Cargador = () => Promise<SesionDatos>;

// El cargador por defecto se importa al usarlo para que el store se pueda probar con node --test (http_services toca el navegador).
let cargador: Cargador = async () => {
    const { http } = await import('../services/http_services');
    return (await http({ silencioso: true }).get('/api/v1/sesion')).data as SesionDatos;
};

/** Cambia de dónde se lee la sesión (pruebas). */
export function configurarSesion(nuevo: Cargador): void {
    cargador = nuevo;
}

// Una sola petición en vuelo, aunque varios componentes pidan la sesión a la vez.
let enVuelo: Promise<SesionDatos> | null = null;

export const useSesion = defineStore('sesion', {
    state: () => ({ datos: null as SesionDatos | null }),
    getters: {
        cargada: (estado): boolean => estado.datos !== null,
        hayUsuario: (estado): boolean => !!estado.datos && estado.datos.id != null,
        esDocente(): boolean { return this.hayUsuario && this.datos?.tipo_registro === 'docente'; },
        esAdministrador(): boolean { return this.hayUsuario && this.datos?.tipo_registro === 'administrador'; },
        asistente(): boolean { return this.hayUsuario && this.datos?.asistente === true; },
    },
    actions: {
        async cargar(forzar = false): Promise<SesionDatos> {
            if (this.datos && !forzar) return this.datos;
            if (!enVuelo) {
                enVuelo = cargador().then((d) => { this.datos = d; return d; }).finally(() => { enVuelo = null; });
            }

            return enVuelo;
        },
        /** Al cerrar sesión no queda nada del usuario en memoria. */
        cerrar(): void {
            this.datos = null;
            enVuelo = null;
        },
    },
});
