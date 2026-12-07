const cargados = new Map();

/** Carga un <script> clásico una sola vez, cuando hace falta (p. ej. librerías pesadas de uso puntual). */
export function cargarScript(url) {
    if (!cargados.has(url)) {
        cargados.set(url, new Promise((resolver, rechazar) => {
            const s = document.createElement('script');
            s.src = url;
            s.onload = resolver;
            s.onerror = () => { cargados.delete(url); rechazar(new Error('No se pudo cargar ' + url)); };
            document.head.appendChild(s);
        }));
    }

    return cargados.get(url);
}
