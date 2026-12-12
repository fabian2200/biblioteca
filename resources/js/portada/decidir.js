// Decisiones puras de la portada 3D (sin DOM ni three): se prueban con node --test.

/** 'estatica' (sin WebGL o "reducir movimiento"), 'intro' (primera vez de la sesión) o 'sin-intro'. */
export function modoPortada({ webgl, reducido, introVista }) {
    if (!webgl || reducido) return 'estatica';
    return introVista ? 'sin-intro' : 'intro';
}

/** Progreso suavizado (smoothstep) de la intro: 0..1 a partir de los segundos transcurridos. */
export function progresoIntro(segundos, duracion) {
    const p = Math.min(Math.max(segundos / duracion, 0), 1);
    return p * p * (3 - 2 * p);
}

/** Tope de resolución: las pantallas densas no pagan más de 1,75x. */
export function pixelRatio(dpr) {
    return Math.min(dpr || 1, 1.75);
}

// ---- Búsqueda dentro de la portada ----

/** 'viaje' (cámara y libros) o 'simple' (sin WebGL o con "reducir movimiento": la hoja aparece sin viaje). */
export function modoViaje({ webgl, reducido }) {
    return !webgl || reducido ? 'simple' : 'viaje';
}

/**
 * Qué animar y cuánto esperar. origen: 'envio' (pulsó Buscar), 'directa' (entrada o recarga con ?q=),
 * 'restaurar' (vuelta desde un contenido con caché vigente).
 */
export function calendarioBusqueda({ modo, origen, enCache }) {
    const maxMs = 8000;
    if (origen === 'restaurar') return { viaje: false, libros: false, minMs: 0, maxMs };
    if (origen === 'directa') return { viaje: false, libros: false, minMs: 450, maxMs };
    if (modo === 'simple') return { viaje: false, libros: false, minMs: 0, maxMs };
    return { viaje: true, libros: true, minMs: enCache ? 450 : 900, maxMs };
}

/** Ambiente de la escena y patrón de la hoja por tipo de resultado (colores a ojo, contraste AA en la hoja). */
export const TINTES = {
    contenido: { fondo: 0xf2e4c2, luz: 0xfff1d6, patron: 'libros' },
    imagenes: { fondo: 0xdcead9, luz: 0xeaf7f0, patron: 'fotos' },
    videos: { fondo: 0xf0d6b0, luz: 0xffe3c0, patron: 'cine' },
};
TINTES.metafactos = TINTES.imagenes;

export function tinteDe(tipo) {
    return TINTES[tipo] || TINTES.contenido;
}

/** Interpolación RGB entre dos colores 0xRRGGBB; t se acota a 0..1. */
export function mezclarColor(a, b, t) {
    const k = Math.min(Math.max(t, 0), 1);
    const canal = d => {
        const ca = (a >> d) & 255;
        const cb = (b >> d) & 255;
        return Math.round(ca + (cb - ca) * k);
    };
    return (canal(16) << 16) | (canal(8) << 8) | canal(0);
}

/** Con la hoja abierta la escena se dibuja a ~12 fps (80 ms entre cuadros). */
export function debeRenderizar({ msDesdeUltimo, reposo }) {
    return !reposo || msDesdeUltimo >= 80;
}
