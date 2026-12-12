import test from 'node:test';
import assert from 'node:assert/strict';
import { modoViaje, calendarioBusqueda, tinteDe, TINTES, mezclarColor, debeRenderizar } from '../../resources/js/portada/decidir.js';

test('modoViaje: simple sin WebGL o con reducir movimiento', () => {
    assert.equal(modoViaje({ webgl: false, reducido: false }), 'simple');
    assert.equal(modoViaje({ webgl: true, reducido: true }), 'simple');
    assert.equal(modoViaje({ webgl: true, reducido: false }), 'viaje');
});
test('calendarioBusqueda por modo y origen', () => {
    assert.deepEqual(calendarioBusqueda({ modo: 'viaje', origen: 'envio', enCache: false }), { viaje: true, libros: true, minMs: 900, maxMs: 8000 });
    assert.equal(calendarioBusqueda({ modo: 'viaje', origen: 'envio', enCache: true }).minMs, 450);
    assert.deepEqual(calendarioBusqueda({ modo: 'simple', origen: 'envio', enCache: false }), { viaje: false, libros: false, minMs: 0, maxMs: 8000 });
    assert.deepEqual(calendarioBusqueda({ modo: 'viaje', origen: 'directa', enCache: false }), { viaje: false, libros: false, minMs: 450, maxMs: 8000 });
    assert.deepEqual(calendarioBusqueda({ modo: 'viaje', origen: 'restaurar', enCache: true }), { viaje: false, libros: false, minMs: 0, maxMs: 8000 });
});
test('tintes por tipo', () => {
    assert.equal(tinteDe('contenido').fondo, 0xf2e4c2);
    assert.deepEqual(tinteDe('metafactos'), tinteDe('imagenes'));
    assert.deepEqual(tinteDe('xx'), tinteDe('contenido'));
    assert.equal(TINTES.contenido.patron, 'libros');
    assert.equal(TINTES.imagenes.patron, 'fotos');
    assert.equal(TINTES.videos.patron, 'cine');
});
test('mezclarColor interpola en RGB y acota t', () => {
    assert.equal(mezclarColor(0x000000, 0xffffff, 0.5), 0x808080);
    assert.equal(mezclarColor(0x102030, 0xffffff, -2), 0x102030);
    assert.equal(mezclarColor(0x102030, 0xffffff, 9), 0xffffff);
});
test('debeRenderizar limita a ~12 fps en reposo', () => {
    assert.equal(debeRenderizar({ msDesdeUltimo: 10, reposo: true }), false);
    assert.equal(debeRenderizar({ msDesdeUltimo: 80, reposo: true }), true);
    assert.equal(debeRenderizar({ msDesdeUltimo: 1, reposo: false }), true);
});
