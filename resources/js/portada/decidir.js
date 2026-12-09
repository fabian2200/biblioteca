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
