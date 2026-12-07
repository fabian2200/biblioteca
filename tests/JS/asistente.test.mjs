import test from 'node:test';
import assert from 'node:assert/strict';
import { consultarAsistente, ErrorAsistente } from '../../resources/js/services/asistente.ts';

const codificar = new TextEncoder();

/** Respuesta de fetch simulada: el cuerpo llega en los trozos dados (pueden cortar una línea a la mitad). */
const respuestaFlujo = (trozos, { ok = true, status = 200 } = {}) => ({
    ok, status,
    json: async () => { throw new Error('no es json'); },
    body: { getReader: () => { let i = 0; return { read: async () => (i < trozos.length ? { done: false, value: codificar.encode(trozos[i++]) } : { done: true }) }; } },
});
const respuestaError = (status, cuerpo) => ({ ok: false, status, json: async () => { if (cuerpo === undefined) throw new Error('x'); return cuerpo; } });
const deps = (fetchFn) => ({ fetchFn, token: () => 'tok123' });
const cuerpo = { tipo: 'N', id: 5, mensaje: 'Hola' };

test('entrega cada trozo aunque una línea llegue partida y cierra con fin', async () => {
    const trozos = ['{"texto":"<p>Hol', 'a</p>"}\n{"tex', 'to":" más"}\n{"fin":true}\n'];
    const recibidos = [];

    await consultarAsistente(deps(async () => respuestaFlujo(trozos)), cuerpo, t => recibidos.push(t));

    assert.deepEqual(recibidos, ['<p>Hola</p>', ' más']);
});

test('envía credenciales, token CSRF y el cuerpo JSON', async () => {
    let args;
    await consultarAsistente(deps(async (...a) => { args = a; return respuestaFlujo(['{"fin":true}\n']); }), cuerpo, () => {});

    assert.equal(args[0], '/api/v1/asistente');
    assert.equal(args[1].credentials, 'same-origin');
    assert.equal(args[1].headers['X-XSRF-TOKEN'], 'tok123');
    assert.deepEqual(JSON.parse(args[1].body), cuerpo);
});

test('un evento de error o un flujo sin fin rechazan con mensaje para el usuario', async () => {
    await assert.rejects(consultarAsistente(deps(async () => respuestaFlujo(['{"texto":"a"}\n{"error":"se cayó"}\n'])), cuerpo, () => {}), { mensaje: 'se cayó' });
    await assert.rejects(consultarAsistente(deps(async () => respuestaFlujo(['{"texto":"a"}\n'])), cuerpo, () => {}), /se cortó/);
    await assert.rejects(consultarAsistente(deps(async () => respuestaFlujo(['basura\n'])), cuerpo, () => {}), ErrorAsistente);
});

test('401, 429, 404 y 503 muestran un mensaje claro y llevan el estado', async () => {
    const casos = [[401, undefined, /Inicia sesión/], [429, undefined, /muchas preguntas/], [404, undefined, /no está disponible/], [503, { detail: 'El asistente no está disponible en este momento.' }, /no está disponible/], [422, { mensaje: 'El campo mensaje es obligatorio.' }, /obligatorio/]];

    for (const [status, c, patron] of casos) {
        await assert.rejects(consultarAsistente(deps(async () => respuestaError(status, c)), cuerpo, () => {}), (e) => e instanceof ErrorAsistente && e.estado === status && patron.test(e.mensaje));
    }
});

test('sin conexión: ErrorAsistente con mensaje de red', async () => {
    await assert.rejects(consultarAsistente(deps(async () => { throw new TypeError('Failed to fetch'); }), cuerpo, () => {}), /conexión/);
});
