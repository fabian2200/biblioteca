import test from 'node:test';
import assert from 'node:assert/strict';
import { crearFlujo } from '../../resources/js/services/busquedaFlujo.js';
import { CacheBusqueda } from '../../resources/js/portada/busqueda.js';

const C = (o = {}) => ({ texto: 'celula', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no', ...o });
const espera = (ms = 5) => new Promise(r => setTimeout(r, ms));

function montar({ corrige = null, sugiere = '', corregirFalla = false, retraso = 5 } = {}) {
    const log = [];
    const f = {
        log,
        busqueda: async (texto) => { log.push('b-ini:' + texto); await espera(retraso); log.push('b-fin:' + texto); return { data: [{ id: texto }] }; },
        total: async (texto) => { log.push('t-ini:' + texto); await espera(retraso); log.push('t-fin:' + texto); return { data: { numero_registros: 1, paginas_consulta: 1 } }; },
        corregir: async (texto) => {
            log.push('c-ini:' + texto);
            await espera(retraso);
            if (corregirFalla) throw new Error('x');
            return { data: { cadena: corrige ?? texto, corregido: corrige != null, success: true, ...(sugiere ? { sugerido: sugiere } : {}) } };
        },
    };
    f.flujo = crearFlujo({ busqueda: f.busqueda, total: f.total, corregir: f.corregir, cache: new CacheBusqueda() });
    return f;
}
const cuenta = (log, pre) => log.filter(l => l.startsWith(pre)).length;

test('busqueda y total empiezan antes de que cualquiera termine', async () => {
    const m = montar();
    await m.flujo.buscar(C());
    const iniB = m.log.indexOf('b-ini:celula'), iniT = m.log.indexOf('t-ini:celula');
    assert.ok(Math.max(iniB, iniT) < Math.min(m.log.indexOf('b-fin:celula'), m.log.indexOf('t-fin:celula')));
});
test('corrector sin cambios: una busqueda y un total', async () => {
    const m = montar();
    const r = await m.flujo.buscar(C());
    assert.equal(cuenta(m.log, 'b-ini'), 1);
    assert.equal(cuenta(m.log, 't-ini'), 1);
    assert.equal(r.corregido, false);
    assert.equal(r.total.numero_registros, 1);
});
test('corrector con cambio: repite con el corregido y deja alias', async () => {
    const m = montar({ corrige: 'célula' });
    const r = await m.flujo.buscar(C());
    assert.equal(cuenta(m.log, 'b-ini'), 2);
    assert.equal(cuenta(m.log, 't-ini'), 2);
    assert.ok(m.log.includes('b-ini:célula'));
    assert.equal(r.corregido, true);
    assert.equal(r.texto, 'célula');
    const antes = m.log.length;
    const r2 = await m.flujo.buscar(C());
    assert.equal(m.log.length, antes);
    assert.equal(r2.desdeCache, true);
});
test('empate: conserva el original y propaga sugerido', async () => {
    const m = montar({ sugiere: 'sello' });
    const r = await m.flujo.buscar(C({ texto: 'suello' }));
    assert.equal(cuenta(m.log, 'b-ini'), 1);
    assert.equal(r.sugerido, 'sello');
    assert.equal(r.corregido, false);
});
test('pagina 2 de contenido pide total (para el paginador) pero no el corrector', async () => {
    const m = montar();
    const r = await m.flujo.buscar(C({ pagina: 2 }));
    assert.equal(cuenta(m.log, 'c-ini'), 0);
    assert.equal(cuenta(m.log, 't-ini'), 1);
    assert.equal(r.total.numero_registros, 1);
});
test('imagenes: corrector en la pagina 1, sin total; pagina 2 sin nada de eso', async () => {
    const m = montar();
    await m.flujo.buscar(C({ tipo: 'imagenes' }));
    assert.equal(cuenta(m.log, 'c-ini'), 1);
    assert.equal(cuenta(m.log, 't-ini'), 0);
    const m2 = montar();
    await m2.flujo.buscar(C({ tipo: 'imagenes', pagina: 2 }));
    assert.equal(cuenta(m2.log, 'c-ini') + cuenta(m2.log, 't-ini'), 0);
    const m3 = montar();
    await m3.flujo.buscar(C({ tipo: 'metafactos' }));
    assert.equal(cuenta(m3.log, 'c-ini') + cuenta(m3.log, 't-ini'), 0);
});
test('corregido solo al llegar por el alias, no al buscar el texto ya corregido', async () => {
    const m = montar({ corrige: 'célula' });
    await m.flujo.buscar(C());
    const directo = await m.flujo.buscar(C({ texto: 'célula' }));
    assert.equal(directo.corregido, false);
    const alias = await m.flujo.buscar(C());
    assert.equal(alias.corregido, true);
});
test('espacios al borde no cuentan como corrección', async () => {
    const m = montar({ corrige: 'celula' });
    const r = await m.flujo.buscar(C({ texto: ' celula ' }));
    assert.equal(r.corregido, false);
    assert.equal(cuenta(m.log, 'b-ini'), 1);
});
test('repetir la misma consulta sale de la caché', async () => {
    const m = montar();
    await m.flujo.buscar(C());
    const n = m.log.length;
    const r = await m.flujo.buscar(C());
    assert.equal(m.log.length, n);
    assert.equal(r.desdeCache, true);
});
test('abortar rechaza con AbortError y no llena la caché', async () => {
    const m = montar({ retraso: 20 });
    const ac = new AbortController();
    const p = m.flujo.buscar(C(), { signal: ac.signal });
    await espera(5); ac.abort();
    await assert.rejects(p, { name: 'AbortError' });
    const n = m.log.length;
    await m.flujo.buscar(C());
    assert.ok(m.log.length > n, 'la caché no guardó la abortada');
});
test('si el corrector falla el resultado llega igual', async () => {
    const m = montar({ corregirFalla: true });
    const r = await m.flujo.buscar(C());
    assert.equal(r.corregido, false);
    assert.equal(r.datos.length, 1);
});
test('tiempo con reloj inyectado', async () => {
    let t = 1000;
    const flujo = crearFlujo({ busqueda: async () => { t += 1234; return { data: [] }; }, total: async () => ({ data: {} }), corregir: async x => ({ data: { cadena: x, corregido: false } }), cache: new CacheBusqueda(), ahora: () => t });
    const r = await flujo.buscar(C());
    assert.equal(r.tiempo, 1.23);
});

test('una consulta idéntica en vuelo se comparte (precarga + clic) y no repite la petición', async () => {
    const m = montar({ retraso: 20 });
    const [a, b] = await Promise.all([m.flujo.buscar(C({ pagina: 2 })), m.flujo.buscar(C({ pagina: 2 }))]);
    assert.equal(cuenta(m.log, 'b-ini'), 1);
    assert.deepEqual(a.datos, b.datos);
});
test('si quien inició la petición compartida la aborta, el otro no se queda sin respuesta', async () => {
    const m = montar({ retraso: 20 });
    const ac = new AbortController();
    const primera = m.flujo.buscar(C({ pagina: 2 }), { signal: ac.signal });
    const segunda = m.flujo.buscar(C({ pagina: 2 }));
    await espera(5); ac.abort();
    await assert.rejects(primera, { name: 'AbortError' });
    const r = await segunda;
    assert.equal(r.datos.length, 1);
});
test('desde la caché el tiempo mostrado es 0, no el de la búsqueda original', async () => {
    const m = montar({ retraso: 15 });
    const r1 = await m.flujo.buscar(C());
    assert.ok(r1.tiempo > 0);
    const r2 = await m.flujo.buscar(C());
    assert.equal(r2.tiempo, 0);
});
