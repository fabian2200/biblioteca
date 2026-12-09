import test from 'node:test';
import assert from 'node:assert/strict';
import { crearTiempoReal } from '../../resources/js/services/tiempoReal.ts';

/** Entorno simulado: reloj y temporizadores manuales, fetch con guion y EventSource falso. */
function entorno({ visible = true, sse = false, respuestas = [] } = {}) {
    const e = { visible, llamadas: [], timers: [], fuentes: [], oyentesVisibilidad: [], eventos: [] };
    e.fetchFn = async (url, opciones = {}) => {
        e.llamadas.push({ url, etag: opciones.headers && opciones.headers['If-None-Match'] });
        const r = respuestas.shift() ?? { status: 304 };
        if (r.error) throw new Error('red');
        return { status: r.status ?? 200, ok: (r.status ?? 200) < 300, headers: { get: () => r.etag ?? null }, json: async () => r.cuerpo };
    };
    e.programar = (fn, ms) => { const t = { fn, ms, vivo: true }; e.timers.push(t); return t; };
    e.cancelar = (t) => { if (t) t.vivo = false; };
    e.crearEventSource = (url) => {
        const f = { url, cerrada: false, oyentes: {}, close() { this.cerrada = true; }, addEventListener(n, fn) { this.oyentes[n] = fn; }, onerror: null };
        e.fuentes.push(f);
        return f;
    };
    e.deps = { fetchFn: e.fetchFn, programar: e.programar, cancelar: e.cancelar, visible: () => e.visible, sesionConSse: () => sse,
        crearEventSource: e.crearEventSource, escucharVisibilidad: (cb) => { e.oyentesVisibilidad.push(cb); } };
    /** Ejecuta el último temporizador vivo y espera a que termine su consulta. */
    e.avanzar = async () => { const t = [...e.timers].reverse().find(x => x.vivo); assert.ok(t, 'hay un temporizador'); t.vivo = false; await t.fn(); await new Promise(r => setImmediate(r)); return t.ms; };
    e.cambiarVisibilidad = async (v) => { e.visible = v; e.oyentesVisibilidad.forEach(cb => cb(v)); await new Promise(r => setImmediate(r)); };
    return e;
}
const resumen = (h) => ({ huella: h, notificaciones: { pendientes: 0, ultima: null }, comunidad: 0, actividad: 0, foro: null });
const ok = (h, etag = `"${h}"`) => ({ status: 200, etag, cuerpo: resumen(h) });

test('sondeo: la primera respuesta avisa; sin cambios el intervalo crece 10→15→22,5 hasta 60 s y un cambio lo reinicia', async () => {
    const e = entorno({ respuestas: [ok('a'), { status: 304 }, { status: 304 }, { status: 304 }, { status: 304 }, { status: 304 }, { status: 304 }, { status: 304 }, ok('b')] });
    const avisos = [];
    crearTiempoReal(e.deps).suscribir({}, r => avisos.push(r.huella));
    await new Promise(r => setImmediate(r));
    assert.deepEqual(avisos, ['a']);
    assert.equal(e.timers.at(-1).ms, 10000, 'tras un cambio, 10 s');
    const intervalos = [];
    for (let i = 0; i < 7; i++) intervalos.push(await e.avanzar());
    assert.deepEqual(intervalos, [10000, 15000, 22500, 33750, 50625, 60000, 60000]);
    assert.equal(e.llamadas[1].etag, '"a"', 'usa If-None-Match con el ETag anterior');
    await e.avanzar();
    assert.deepEqual(avisos, ['a', 'b']);
    assert.equal(e.timers.at(-1).ms, 10000);
});

test('pestaña oculta: no consulta; al volver visible consulta de inmediato y vuelve a 10 s', async () => {
    const e = entorno({ visible: false, respuestas: [ok('a'), { status: 304 }] });
    crearTiempoReal(e.deps).suscribir({}, () => {});
    await new Promise(r => setImmediate(r));
    assert.equal(e.llamadas.length, 0);
    await e.avanzar();
    assert.equal(e.llamadas.length, 0, 'sigue oculta: ni siquiera con el temporizador');
    await e.cambiarVisibilidad(true);
    assert.equal(e.llamadas.length, 1);
    assert.equal(e.timers.at(-1).ms, 10000);
});

test('401 y 403 detienen el sondeo; un fallo de red solo espacia', async () => {
    for (const status of [401, 403]) {
        const e = entorno({ respuestas: [{ status }] });
        crearTiempoReal(e.deps).suscribir({}, () => {});
        await new Promise(r => setImmediate(r));
        assert.equal(e.timers.filter(t => t.vivo).length, 0, `${status} no reprograma`);
    }
    const e = entorno({ respuestas: [{ error: true }] });
    crearTiempoReal(e.deps).suscribir({}, () => {});
    await new Promise(r => setImmediate(r));
    assert.equal(e.timers.filter(t => t.vivo).length, 1);
});

test('foro: la URL lleva el identificador y cada foro es un canal aparte', async () => {
    const e = entorno({ respuestas: [ok('a'), ok('f')] });
    const t = crearTiempoReal(e.deps);
    t.suscribir({}, () => {});
    t.suscribir({ foro: 'abc123' }, () => {});
    await new Promise(r => setImmediate(r));
    assert.deepEqual(e.llamadas.map(l => l.url).sort(), ['/api/v1/novedades', '/api/v1/novedades?foro=abc123']);
});

test('dos suscripciones iguales comparten una consulta y cancelar la última detiene el temporizador', async () => {
    const e = entorno({ respuestas: [ok('a')] });
    const t = crearTiempoReal(e.deps);
    const a = [], b = [];
    const c1 = t.suscribir({}, r => a.push(r.huella));
    const c2 = t.suscribir({}, r => b.push(r.huella));
    await new Promise(r => setImmediate(r));
    assert.equal(e.llamadas.length, 1);
    assert.deepEqual([a, b], [['a'], ['a']]);
    c1();
    assert.equal(e.timers.filter(x => x.vivo).length, 1, 'queda un suscriptor');
    c2();
    assert.equal(e.timers.filter(x => x.vivo).length, 0);
});

test('SSE: entrega cada evento, comparte la conexión y cierra al cancelar', async () => {
    const e = entorno({ sse: true });
    const t = crearTiempoReal(e.deps);
    const a = [], b = [];
    const c1 = t.suscribir({}, r => a.push(r.huella));
    const c2 = t.suscribir({}, r => b.push(r.huella));
    assert.equal(e.fuentes.length, 1);
    assert.equal(e.fuentes[0].url, '/api/v1/eventos');
    e.fuentes[0].oyentes.novedades({ data: JSON.stringify(resumen('x')) });
    e.fuentes[0].oyentes.novedades({ data: JSON.stringify(resumen('x')) }); // misma huella: no repite
    e.fuentes[0].oyentes.novedades({ data: JSON.stringify(resumen('y')) });
    assert.deepEqual(a, ['x', 'y']);
    assert.deepEqual(b, ['x', 'y']);
    assert.equal(e.llamadas.length, 0, 'con SSE no sondea');
    c1(); assert.equal(e.fuentes[0].cerrada, false);
    c2(); assert.equal(e.fuentes[0].cerrada, true);
});

test('SSE: dos errores seguidos sin recibir nada pasan al sondeo; un error tras recibir (fin de ventana) no', async () => {
    const e = entorno({ sse: true, respuestas: [ok('p')] });
    const avisos = [];
    crearTiempoReal(e.deps).suscribir({}, r => avisos.push(r.huella));
    const f = e.fuentes[0];
    f.oyentes.novedades({ data: JSON.stringify(resumen('x')) });
    f.onerror(); // fin normal de la ventana
    assert.equal(f.cerrada, false);
    f.oyentes.novedades({ data: JSON.stringify(resumen('x')) });
    f.onerror();
    f.onerror(); // dos seguidos sin mensajes: no hay SSE
    assert.equal(f.cerrada, true);
    await new Promise(r => setImmediate(r));
    assert.equal(e.llamadas.length, 1, 'sondea');
    assert.ok(avisos.includes('p'));
});
