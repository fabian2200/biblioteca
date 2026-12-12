import test from 'node:test';
import assert from 'node:assert/strict';
import { claseDeRuta, aplicarClase } from '../../resources/js/shell/estilo.js';

test('claseDeRuta: portada, interior y administración', () => {
    assert.equal(claseDeRuta('/'), 'portada');
    assert.equal(claseDeRuta('/historial'), 'ev');
    assert.equal(claseDeRuta('/contenido/5/documento'), 'ev');
    assert.equal(claseDeRuta('/admin'), 'ev-admin');
    assert.equal(claseDeRuta('/dashboard'), 'ev-admin');
    assert.equal(claseDeRuta('/editar-contenido'), 'ev-admin');
    assert.equal(claseDeRuta('/foros-profesor'), 'ev-admin');
    assert.equal(claseDeRuta('/foros'), 'ev', 'el prefijo no debe confundir /foros con /foros-profesor');
    assert.equal(claseDeRuta('/administrador-falso'), 'ev');
});
test('aplicarClase quita ev/ev-admin previas, añade la nueva y respeta el resto', () => {
    const clases = new Set(['ev', 'ev-admin', 'otra', 'portada-3d']);
    const body = { classList: { remove: (...c) => c.forEach(x => clases.delete(x)), add: c => clases.add(c) } };
    aplicarClase(body, 'ev');
    assert.deepEqual([...clases].sort(), ['ev', 'otra', 'portada-3d']);
    aplicarClase(body, 'portada');
    assert.deepEqual([...clases].sort(), ['otra', 'portada-3d']);
});
