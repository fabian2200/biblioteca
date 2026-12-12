import test from 'node:test';
import assert from 'node:assert/strict';
import { leerConsulta, aQuery, claveCache, queryDesdeRutaVieja, CacheBusqueda, TIPOS, TIPOS_CON_FILTRO } from '../../resources/js/portada/busqueda.js';

test('sin q o solo espacios no hay consulta', () => {
    assert.equal(leerConsulta({}), null);
    assert.equal(leerConsulta({ q: '  ', tipo: 'videos' }), null);
});
test('valores por defecto y saneamiento de tipo y página', () => {
    assert.deepEqual(leerConsulta({ q: 'células' }), { texto: 'células', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no' });
    assert.equal(leerConsulta({ q: 'a', tipo: 'xx' }).tipo, 'contenido');
    assert.equal(leerConsulta({ q: 'a', p: '-3' }).pagina, 1);
    assert.equal(leerConsulta({ q: 'a', p: 'abc' }).pagina, 1);
    assert.equal(leerConsulta({ q: 'a', p: '4' }).pagina, 4);
});
test('ida y vuelta conserva el texto', () => {
    for (const texto of ['a&b=c', '100% real', '  espacios ', 'ñandú', 'x'.repeat(200)]) {
        const c = { texto, tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no' };
        const q = aQuery(c);
        assert.equal(leerConsulta(q) === null, texto.trim() === '');
        if (texto.trim()) assert.deepEqual(leerConsulta(q), c);
    }
});
test('aQuery omite p=1 y filtros en tipos que no los admiten', () => {
    assert.deepEqual(aQuery({ texto: 'a', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no' }), { q: 'a' });
    assert.deepEqual(aQuery({ texto: 'a', tipo: 'imagenes', pagina: 2, grado: '7', asignatura: 'x' }), { q: 'a', tipo: 'imagenes', p: '2' });
    assert.deepEqual(aQuery({ texto: 'a', tipo: 'videos', pagina: 1, grado: '7', asignatura: 'no' }), { q: 'a', tipo: 'videos', grado: '7' });
    assert.deepEqual(TIPOS, ['contenido', 'imagenes', 'videos', 'metafactos']);
    assert.deepEqual(TIPOS_CON_FILTRO, ['contenido', 'videos']);
});
test('claveCache normaliza el texto', () => {
    const base = { tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no' };
    assert.equal(claveCache({ ...base, texto: ' Célula ' }), claveCache({ ...base, texto: 'célula' }));
    assert.notEqual(claveCache({ ...base, texto: 'a' }), claveCache({ ...base, texto: 'a', pagina: 2 }));
});
test('rutas viejas pasan a query nueva', () => {
    assert.deepEqual(queryDesdeRutaVieja({ texto: 'x', tipo: 'imagenes', pagina: '3' }), { q: 'x', tipo: 'imagenes', p: '3' });
    assert.deepEqual(queryDesdeRutaVieja({ texto: 'x', tipo: 'raro' }), { q: 'x' });
});
test('CacheBusqueda: LRU, vencimiento, alias y clear', () => {
    const c = new CacheBusqueda({ max: 2 });
    c.set('a', 1); c.set('b', 2); c.get('a'); c.set('c', 3);
    assert.equal(c.get('b'), undefined);
    assert.equal(c.get('a'), 1);
    let t = 0;
    const v = new CacheBusqueda({ ttlMs: 100, ahora: () => t });
    v.set('x', 1); v.alias('orig', 'x');
    assert.equal(v.get('orig'), 1);
    t = 101;
    assert.equal(v.get('x'), undefined);
    assert.equal(v.get('orig'), undefined);
    c.clear(); assert.equal(c.size, 0);
});
