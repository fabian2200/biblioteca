// Service worker de BiblioPED (generado por scripts/generar-sw.mjs; no editar public/sw.js).
// Solo guarda lo público: activos versionados y respuestas del catálogo. Nada personal (ver reglas.js).
const VERSION = '__VERSION__';
const CACHE_ACTIVOS = 'activos-' + VERSION;
const CACHE_DATOS = 'datos-catalogo';
const CACHE_SHELL = 'shell-anonimo';
const PRECACHE = __PRECACHE__;

/*__REGLAS__*/

const SHELL = '/__shell';

// La «carcasa» sin sesión (credentials: 'omit'): sin nombre ni menú de nadie. Es lo que se muestra al recargar sin red.
async function guardarShell() {
    try {
        const r = await fetch('/', { credentials: 'omit', headers: { Accept: 'text/html' } });
        if (r.ok) await (await caches.open(CACHE_SHELL)).put(SHELL, r);
    } catch (e) { /* sin red: se reintenta en la próxima instalación */ }
}

function guardable(respuesta) {
    return respuesta && respuesta.status === 200 && !/no-store/i.test(respuesta.headers.get('Cache-Control') || '');
}

async function guardar(nombre, peticion, respuesta) {
    if (guardable(respuesta)) await (await caches.open(nombre)).put(peticion, respuesta.clone());
    return respuesta;
}

self.addEventListener('install', (evento) => {
    evento.waitUntil((async () => {
        const cache = await caches.open(CACHE_ACTIVOS);
        await Promise.all(PRECACHE.map((ruta) => cache.add(ruta).catch(() => {})));
        await guardarShell();
    })());
});

self.addEventListener('activate', (evento) => {
    evento.waitUntil((async () => {
        for (const nombre of await caches.keys()) {
            if (nombre.startsWith('activos-') && nombre !== CACHE_ACTIVOS) await caches.delete(nombre);
        }
        await self.clients.claim();
    })());
});

self.addEventListener('message', (evento) => {
    const tipo = evento.data && evento.data.tipo;
    if (tipo === 'saltar-espera') self.skipWaiting();
    // Al cerrar sesión se olvida lo consultado: el equipo puede ser compartido.
    if (tipo === 'limpiar') evento.waitUntil(Promise.all([caches.delete(CACHE_DATOS), caches.delete(CACHE_SHELL)]).then(guardarShell));
});

self.addEventListener('fetch', (evento) => {
    const peticion = evento.request;
    const url = new URL(peticion.url);
    if (url.origin !== self.location.origin) return;
    const estrategia = decidir(url, peticion.method, peticion.mode === 'navigate');
    if (estrategia === 'solo-red') return;

    if (estrategia === 'precache') {
        evento.respondWith(caches.match(peticion).then((copia) => copia || fetch(peticion).then((r) => guardar(CACHE_ACTIVOS, peticion, r))));
        return;
    }

    if (peticion.mode === 'navigate') {
        evento.respondWith(fetch(peticion).catch(async () => (await (await caches.open(CACHE_SHELL)).match(SHELL)) || (await caches.match('/offline.html')) || Response.error()));
        return;
    }

    evento.respondWith(fetch(peticion).then((r) => guardar(CACHE_DATOS, peticion, r)).catch(async () => (await caches.match(peticion)) || Response.error()));
});
