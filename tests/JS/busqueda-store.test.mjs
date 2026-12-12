import test from 'node:test';
import assert from 'node:assert/strict';
import { createPinia, setActivePinia } from 'pinia';
import { useBusqueda, configurarFlujo, cacheBusqueda } from '../../resources/js/stores/busqueda.ts';
import { useSesion, configurarSesion } from '../../resources/js/stores/sesion.ts';

const C = (o = {}) => ({ texto: 'a', tipo: 'contenido', pagina: 1, grado: 'no', asignatura: 'no', ...o });
const res = (o = {}) => ({ texto: 'a', corregido: false, sugerido: '', datos: [1], total: { numero_registros: 1, paginas_consulta: 1 }, tiempo: 0.1, desdeCache: false, ...o });
function nuevo(fn) { setActivePinia(createPinia()); configurarFlujo({ buscar: fn }); return useBusqueda(); }

test('buscar pasa de inactivo a cargando a listo con los campos', async () => {
    const s = nuevo(async () => res({ sugerido: 'sello' }));
    assert.equal(s.estado, 'inactivo');
    const p = s.buscar(C());
    assert.equal(s.estado, 'cargando');
    await p;
    assert.equal(s.estado, 'listo');
    assert.deepEqual(s.datos, [1]);
    assert.equal(s.sugerido, 'sello');
});
test('dos buscar seguidas: solo cuenta la última aunque la primera resuelva después', async () => {
    const s = nuevo(async (c) => { await new Promise(r => setTimeout(r, c.texto === 'lenta' ? 30 : 1)); return res({ texto: c.texto, datos: [c.texto] }); });
    const a = s.buscar(C({ texto: 'lenta' }));
    const b = s.buscar(C({ texto: 'rapida' }));
    await Promise.all([a, b]);
    assert.deepEqual(s.datos, ['rapida']);
    assert.equal(s.texto, 'rapida');
});
test('flujo que rechaza deja estado error con mensaje', async () => {
    const s = nuevo(async () => { throw new Error('caído'); });
    await s.buscar(C());
    assert.equal(s.estado, 'error');
    assert.ok(s.error.length > 0);
});
test('masResultados agrega y marca agotado con []', async () => {
    let n = 0;
    const s = nuevo(async (c) => res({ datos: n++ < 2 ? [c.pagina] : [] }));
    await s.buscar(C({ tipo: 'imagenes' }));
    await s.masResultados();
    assert.deepEqual(s.datos, [1, 2]);
    await s.masResultados();
    assert.equal(s.agotado, true);
});
test('cerrar deja inactivo', async () => {
    const s = nuevo(async () => res());
    await s.buscar(C());
    s.cerrar();
    assert.equal(s.estado, 'inactivo');
    assert.deepEqual(s.datos, []);
});
test('cambiar de usuario vacía la caché', async () => {
    const s = nuevo(async () => res());
    configurarSesion(async () => ({ id: { $oid: 'u1' } }));
    await useSesion().cargar(true);
    await s.buscar(C());
    cacheBusqueda.set('x', 1);
    configurarSesion(async () => ({ id: { $oid: 'u2' } }));
    await useSesion().cargar(true);
    await s.buscar(C({ texto: 'b' }));
    assert.equal(cacheBusqueda.get('x'), undefined);
});

test('agotarTiempo corta la espera, deja error y la respuesta tardía no pisa', async () => {
    const s = nuevo(async (c, o) => { await new Promise(r => setTimeout(r, 30)); return res({ datos: ['tarde'] }); });
    const p = s.buscar(C());
    s.agotarTiempo('tardó');
    assert.equal(s.estado, 'error');
    assert.equal(s.error, 'tardó');
    await p;
    assert.equal(s.estado, 'error');
    assert.deepEqual(s.datos, []);
});

test('precargar llena la caché del flujo sin tocar el estado y calla los errores', async () => {
    const llamadas = [];
    const s = nuevo(async (c) => { llamadas.push(c.pagina); if (c.pagina === 3) throw new Error('x'); return res(); });
    await s.precargar(C({ pagina: 2 }));
    await s.precargar(C({ pagina: 3 }));
    assert.deepEqual(llamadas, [2, 3]);
    assert.equal(s.estado, 'inactivo');
});

test('masResultados: un doble clic pide una sola vez y no duplica', async () => {
    let llamadas = 0;
    const s = nuevo(async (c) => { if (c.pagina === 2) { llamadas++; await new Promise(r => setTimeout(r, 15)); return res({ datos: ['p2'] }); } return res({ datos: ['p1'] }); });
    await s.buscar(C({ tipo: 'imagenes' }));
    await Promise.all([s.masResultados(), s.masResultados()]);
    assert.equal(llamadas, 1);
    assert.deepEqual(s.datos, ['p1', 'p2']);
    assert.equal(s.cargandoMas, false);
});
test('masResultados: la respuesta tardía se descarta si cambió la consulta', async () => {
    const s = nuevo(async (c) => { if (c.pagina === 2) { await new Promise(r => setTimeout(r, 20)); return res({ datos: ['viejo'] }); } return res({ datos: [c.tipo] }); });
    await s.buscar(C({ tipo: 'imagenes' }));
    const p = s.masResultados();
    await s.buscar(C({ tipo: 'videos' }));
    await p;
    assert.deepEqual(s.datos, ['videos']);
    assert.equal(s.pagina, 1);
});
test('tope de espera: pasado topeMs la búsqueda queda en error por tiempo', async () => {
    const s = nuevo(async () => { await new Promise(r => setTimeout(r, 60)); return res(); });
    const p = s.buscar(C(), { topeMs: 15 });
    await new Promise(r => setTimeout(r, 30));
    assert.equal(s.estado, 'error');
    assert.equal(s.tiempoAgotado, true);
    await p;
    assert.equal(s.estado, 'error');
});
test('sin pasar el tope, el temporizador no molesta', async () => {
    const s = nuevo(async () => res());
    await s.buscar(C(), { topeMs: 15 });
    await new Promise(r => setTimeout(r, 30));
    assert.equal(s.estado, 'listo');
});

test('masResultados: un fallo deja errorMas (la lista sigue y el botón puede reintentar)', async () => {
    const s = nuevo(async (c) => { if (c.pagina === 2) throw Object.assign(new Error('x'), { mensaje: 'sin red' }); return res({ datos: ['p1'] }); });
    await s.buscar(C({ tipo: 'imagenes' }));
    await s.masResultados();
    assert.equal(s.errorMas, 'sin red');
    assert.deepEqual(s.datos, ['p1']);
    assert.equal(s.estado, 'listo');
    assert.equal(s.cargandoMas, false);
});
test('un error sin texto no inventa mensaje: la hoja pone el suyo traducido', async () => {
    const s = nuevo(async () => { throw new Error(''); });
    await s.buscar(C());
    assert.equal(s.error, '');
});
