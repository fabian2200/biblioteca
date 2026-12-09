import test from 'node:test';
import assert from 'node:assert/strict';
import { temaInicial, alternar } from '../../resources/js/tema/modo.js';

test('el tema guardado manda sobre la preferencia del sistema', () => {
    assert.equal(temaInicial('claro', true), 'claro');
    assert.equal(temaInicial('oscuro', false), 'oscuro');
});
test('sin preferencia guardada (o con basura) se sigue al sistema', () => {
    assert.equal(temaInicial(null, true), 'oscuro');
    assert.equal(temaInicial('rojo', false), 'claro');
});
test('alternar cambia entre claro y oscuro', () => {
    assert.equal(alternar('claro'), 'oscuro');
    assert.equal(alternar('oscuro'), 'claro');
});
