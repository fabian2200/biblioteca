// Tema claro/oscuro (N13). Solo existe si el servidor activa TEMA_OSCURO (meta "tema-oscuro"). La preferencia se guarda en localStorage.tema.

export function temaInicial(guardado, prefiereOscuro) {
    if (guardado === 'oscuro' || guardado === 'claro') return guardado;
    return prefiereOscuro ? 'oscuro' : 'claro';
}

export function alternar(actual) {
    return actual === 'oscuro' ? 'claro' : 'oscuro';
}

export function iniciarTema(doc = document, almacen = localStorage, media = (q) => window.matchMedia(q)) {
    if (!doc.querySelector('meta[name="tema-oscuro"]')) return null;
    let tema = temaInicial(almacen.getItem('tema'), media('(prefers-color-scheme: dark)').matches);
    const aplicar = () => doc.documentElement.setAttribute('data-tema', tema);
    aplicar();
    const boton = doc.getElementById('bp-tema');
    if (boton) {
        const pintar = () => { boton.setAttribute('aria-pressed', String(tema === 'oscuro')); };
        pintar();
        boton.addEventListener('click', (e) => {
            e.preventDefault();
            tema = alternar(tema);
            almacen.setItem('tema', tema);
            aplicar();
            pintar();
        });
    }
    return tema;
}
