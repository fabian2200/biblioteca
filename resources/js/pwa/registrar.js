// Registra el service worker (PWA=true). Solo en contexto seguro (HTTPS o localhost): en http://192.168.x.x el navegador no lo permite
// y la aplicación sigue funcionando igual, sin avisos.
export function registrarPwa() {
    const meta = document.querySelector('meta[name="pwa"]');
    if (!meta || !window.isSecureContext || !('serviceWorker' in navigator)) return;
    navigator.serviceWorker.register(meta.content).catch(() => {});
}

/** Al cerrar sesión: el worker olvida lo consultado (el equipo puede ser compartido). */
export function limpiarCachesPwa() {
    if ('serviceWorker' in navigator && navigator.serviceWorker.controller) navigator.serviceWorker.controller.postMessage({ tipo: 'limpiar' });
}
