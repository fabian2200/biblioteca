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

import { readFileSync } from 'node:fs';
import { ADMIN } from '../../resources/js/shell/estilo.js';
const blade = readFileSync(new URL('../../resources/views/vue.blade.php', import.meta.url), 'utf8');

test('el CSS de la app se enlaza en el <head> (antes del primer pintado), no al final del body', () => {
    const cabeza = blade.slice(0, blade.indexOf('</head>'));
    assert.ok(cabeza.includes('@vite($entradas)') && cabeza.includes("'resources/js/app.js'"), '@vite debe estar en el head');
    assert.equal(blade.split('@vite(').length - 1, 1);
});

test('la clase ev/ev-admin se pone al abrir el body, con la misma lista que estilo.js', () => {
    const inicio = blade.indexOf('<body');
    const tras = blade.slice(inicio, blade.indexOf('<!-- BEGIN: Header-->'));
    const m = tras.match(/<script>([^]*?)<\/script>/);
    assert.ok(m, 'falta el script de clase al abrir el body');
    const rutas = [...m[1].matchAll(/'(\/[a-z0-9-]+)'/gi)].map(x => x[1]).filter(r => r !== '/');
    assert.deepEqual(rutas.sort(), [...ADMIN].sort());
    // Ejecutarlo contra un body falso da lo mismo que claseDeRuta
    for (const path of ['/historial', '/admin', '/admin/x', '/administrador-falso', '/']) {
        const clases = new Set();
        const body = { classList: { add: c => clases.add(c) } };
        new Function('location', 'document', m[1])({ pathname: path }, { body });
        const esperada = claseDeRuta(path);
        assert.deepEqual([...clases], esperada === 'portada' ? [] : [esperada], path);
    }
});

test('las fuentes del estilo se precargan para que el texto no salte al cambiar de tipografía', () => {
    for (const f of ['fredoka-latin-wght-normal', 'nunito-latin-wght-normal']) {
        assert.match(blade, new RegExp(`rel="preload"[^>]*${f}\\.woff2`));
    }
});

test('con el servidor de desarrollo (public/hot) el CSS también se enlaza en el head para no ver un instante el estilo anterior', () => {
    const cabeza = blade.slice(0, blade.indexOf('</head>'));
    assert.match(cabeza, /isRunningHot\(\)/, 'el head debe distinguir el modo desarrollo');
    for (const css of ['tokens', 'explora-tokens', 'explora-cabecera', 'explora-base', 'explora-visor', 'explora-admin', 'explora-modales']) {
        assert.ok(cabeza.includes(`'${css}'`) && cabeza.includes('resources/css/{$css}.css'), css);
    }
});

test('las fuentes se declaran en la vista con asset() (origen de la página), no en un CSS que Vite puede servir desde otro puerto', () => {
    const cabeza = blade.slice(0, blade.indexOf('</head>'));
    for (const f of ['fredoka-latin-wght-normal', 'nunito-latin-wght-normal']) {
        assert.match(cabeza, new RegExp(`@font-face[^}]*asset\\('fonts/ev/${f}\\.woff2'\\)`), f);
    }
    const tokens = readFileSync(new URL('../../resources/css/explora-tokens.css', import.meta.url), 'utf8');
    assert.ok(!tokens.includes('@font-face'), 'explora-tokens.css no debe declarar @font-face (en dev se serviría desde el puerto de Vite y daría 404)');
});
