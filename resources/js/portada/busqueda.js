// Búsqueda dentro de la portada: URL <-> consulta y caché. Sin DOM ni Vue para poder probarlo con node --test.

export const TIPOS = ['contenido', 'imagenes', 'videos', 'metafactos'];
export const TIPOS_CON_FILTRO = ['contenido', 'videos'];
/** La API rechaza (422) textos de más de 100 caracteres. */
export const MAX_TEXTO = 100;

const primero = v => (Array.isArray(v) ? v[0] : v);

/** Lee ?q&tipo&p&grado&asignatura. Sin q (o solo espacios) no hay búsqueda. */
export function leerConsulta(query = {}) {
    const texto = primero(query.q);
    if (typeof texto !== 'string' || texto.trim() === '') return null;
    const tipoCrudo = primero(query.tipo);
    const tipo = TIPOS.includes(tipoCrudo) ? tipoCrudo : 'contenido';
    const p = Number.parseInt(primero(query.p), 10);
    return {
        texto: texto.slice(0, MAX_TEXTO),
        tipo,
        pagina: Number.isInteger(p) && p >= 1 ? p : 1,
        grado: primero(query.grado) || 'no',
        asignatura: primero(query.asignatura) || 'no',
    };
}

/** Inversa de leerConsulta: omite lo que vale por defecto. */
export function aQuery({ texto, tipo = 'contenido', pagina = 1, grado = 'no', asignatura = 'no' }) {
    const q = { q: texto };
    if (tipo !== 'contenido') q.tipo = tipo;
    if (pagina > 1) q.p = String(pagina);
    if (TIPOS_CON_FILTRO.includes(tipo)) {
        if (grado && grado !== 'no') q.grado = grado;
        if (asignatura && asignatura !== 'no') q.asignatura = asignatura;
    }
    return q;
}

/** ¿La query ya está en su forma canónica? Si no (tipo o página inválidos, parámetros de más, texto largo), la página la reemplaza. */
export function esCanonica(query = {}) {
    const c = leerConsulta(query);
    if (!c) return true;
    const canon = aQuery(c);
    const claves = Object.keys(query);
    return claves.length === Object.keys(canon).length && claves.every(k => canon[k] === primero(query[k]));
}

/** Fragmento de un resultado: si el servidor no lo marcó (<mark>), se recorta a 70 palabras y se resalta la primera aparición. */
export function resaltar(parrafo, texto) {
    if (parrafo == null || parrafo.includes('<mark>')) return parrafo;
    const corto = parrafo.split(' ').slice(0, 70).join(' ') + '...';
    return texto ? corto.replace(texto, () => '<strong>' + texto + '</strong>') : corto;
}

/** Solo se descargan imágenes de http(s), rutas relativas o data:image (el src sale del HTML del contenido). */
export function urlSegura(src) {
    return typeof src === 'string' && /^(https?:\/\/|\/(?!\/)|data:image\/)/i.test(src);
}

export function claveCache({ texto, tipo = 'contenido', pagina = 1, grado = 'no', asignatura = 'no' }) {
    const filtros = TIPOS_CON_FILTRO.includes(tipo) ? `${grado}|${asignatura}` : '';
    return [texto.trim().toLowerCase(), tipo, pagina, filtros].join('\u0001');
}

/** Rutas viejas /resultado-*: el :tipo viejo es el tipo real; faltante o inválido → contenido. */
export function queryDesdeRutaVieja({ texto, tipo, pagina }) {
    return aQuery({ texto, tipo: TIPOS.includes(tipo) ? tipo : 'contenido', pagina: Number.parseInt(pagina, 10) || 1 });
}

/** LRU con vencimiento y alias (texto original → texto corregido). */
export class CacheBusqueda {
    constructor({ max = 30, ttlMs = 300000, ahora = Date.now } = {}) {
        this.max = max;
        this.ttlMs = ttlMs;
        this.ahora = ahora;
        this.mapa = new Map();
        this.alias_ = new Map();
    }

    get size() { return this.mapa.size; }

    get(clave) {
        const real = this.mapa.has(clave) ? clave : this.alias_.get(clave);
        const e = real === undefined ? undefined : this.mapa.get(real);
        if (!e) { this.alias_.delete(clave); return undefined; }
        if (this.ahora() - e.t > this.ttlMs) { this.mapa.delete(real); this.alias_.delete(clave); return undefined; }
        this.mapa.delete(real);
        this.mapa.set(real, e);
        return e.valor;
    }

    set(clave, valor) {
        this.mapa.delete(clave);
        this.mapa.set(clave, { valor, t: this.ahora() });
        while (this.mapa.size > this.max) this.mapa.delete(this.mapa.keys().next().value);
    }

    alias(origen, destino) { if (origen !== destino) this.alias_.set(origen, destino); }

    clear() { this.mapa.clear(); this.alias_.clear(); }
}
