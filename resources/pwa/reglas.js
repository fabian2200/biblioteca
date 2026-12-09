// Qué hace el service worker con cada petición (N7). Funciones puras: se prueban con node --test y scripts/generar-sw.mjs las copia al sw.js.
// Principio: SOLO se guarda lo público (activos versionados y catálogo). Todo lo demás —y todo lo que no sea GET— va a la red.

// Respuestas públicas del catálogo que sirven sin conexión (red primero; la copia solo se usa si no hay red).
export const SOLO_CATALOGO = [
    /^\/api\/v1\/busqueda(\/|$)/,
    /^\/api\/v1\/contenido\/[NT]\/\d+$/,
    /^\/api\/v1\/mentefactos$/,
    /^\/api\/v1\/colegio$/,
];

// Activos que no cambian sin cambiar de nombre (build con hash, tema empaquetado, plantilla fija): caché primero.
export const ACTIVOS = ['/build/assets/', '/tema/', '/app-assets/'];

// Imágenes públicas que el administrador puede reemplazar (logo, avatares): red primero para no mostrar una vieja.
export const IMAGENES = ['/img/', '/avatars/', '/css/'];

/** @returns {'precache' | 'red-primero' | 'solo-red'} */
export function decidir(url, metodo, esNavegacion) {
    if (metodo !== 'GET') return 'solo-red';
    const ruta = url.pathname;
    if (ruta.startsWith('/api/')) return SOLO_CATALOGO.some((re) => re.test(ruta)) ? 'red-primero' : 'solo-red';
    if (ACTIVOS.some((prefijo) => ruta.startsWith(prefijo))) return 'precache';
    if (IMAGENES.some((prefijo) => ruta.startsWith(prefijo))) return 'red-primero';

    return esNavegacion ? 'red-primero' : 'solo-red';
}
