import test from 'node:test';
import assert from 'node:assert/strict';
import { modoPortada, progresoIntro, pixelRatio } from '../../resources/js/portada/decidir.js';

test('sin WebGL o con "reducir movimiento" no se anima: se ve el estado final', () => {
    assert.equal(modoPortada({ webgl: false, reducido: false, introVista: false }), 'estatica');
    assert.equal(modoPortada({ webgl: true, reducido: true, introVista: false }), 'estatica');
});
test('la intro corre solo la primera vez de la sesion', () => {
    assert.equal(modoPortada({ webgl: true, reducido: false, introVista: false }), 'intro');
    assert.equal(modoPortada({ webgl: true, reducido: false, introVista: true }), 'sin-intro');
});
test('progresoIntro avanza de 0 a 1 con suavizado y se queda en 1', () => {
    assert.equal(progresoIntro(0, 2.6), 0);
    assert.equal(progresoIntro(1.3, 2.6), 0.5);
    assert.equal(progresoIntro(2.6, 2.6), 1);
    assert.equal(progresoIntro(9, 2.6), 1);
    assert.equal(progresoIntro(-1, 2.6), 0);
});
test('pixelRatio se limita para no castigar pantallas densas', () => {
    assert.equal(pixelRatio(3), 1.75);
    assert.equal(pixelRatio(1), 1);
    assert.equal(pixelRatio(undefined), 1);
});
