// Estilo Explora por ruta: la portada tiene el suyo (paginaBusqueda.vue gestiona `portada*`); el resto de la SPA usa `ev`,
// y las pantallas de administración `ev-admin` (solo tipografía y botones, sin píldora ni fondo crema).

export const ADMIN = ['/admin', '/dashboard', '/sitioProhibido', '/estadisticas-uso', '/lista-contenido', '/agregar-contenido', '/editar-contenido', '/modulo-3d', '/foros-profesor'];

/** 'portada' | 'ev' | 'ev-admin' según la ruta (coincide con el prefijo completo, no con parte de un segmento). */
export function claseDeRuta(path) {
    if (path === '/') return 'portada';
    return ADMIN.some(p => path === p || path.startsWith(p + '/')) ? 'ev-admin' : 'ev';
}

/** Deja en el body solo la clase indicada de entre `ev` y `ev-admin` ('portada' no añade ninguna). */
export function aplicarClase(body, clase) {
    body.classList.remove('ev', 'ev-admin');
    if (clase === 'ev' || clase === 'ev-admin') body.classList.add(clase);
}
