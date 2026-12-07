import DOMPurify from 'dompurify';

// Los iframes (videos incrustados del editor) solo se permiten con https; todo lo demás que pueda ejecutar script se elimina.
DOMPurify.addHook('uponSanitizeElement', (nodo, datos) => {
    if (datos.tagName === 'iframe') {
        const src = nodo.getAttribute && nodo.getAttribute('src');
        if (!src || !/^https:\/\//i.test(src)) nodo.parentNode && nodo.parentNode.removeChild(nodo);
    }
});
DOMPurify.addHook('afterSanitizeAttributes', nodo => {
    // Los enlaces que abren pestaña nueva no deben poder manipular la ventana de origen.
    if (nodo.tagName === 'A' && nodo.getAttribute('target') === '_blank') nodo.setAttribute('rel', 'noopener noreferrer');
});

const OPCIONES = { ADD_TAGS: ['iframe'], ADD_ATTR: ['allowfullscreen', 'target', 'frameborder'] };

/** HTML seguro para `v-html` / `innerHTML`: texto de usuarios, contenido del editor y respuestas de la API. */
export function sanear(html) {
    return html == null ? '' : DOMPurify.sanitize(String(html), OPCIONES);
}
