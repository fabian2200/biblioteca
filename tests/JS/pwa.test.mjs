import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import vm from 'node:vm';
import { execFileSync } from 'node:child_process';
import { decidir, SOLO_CATALOGO } from '../../resources/pwa/reglas.js';

const d = (ruta, metodo = 'GET', navegacion = false) => decidir(new URL(ruta, 'http://sitio.local'), metodo, navegacion);

test('la API personal nunca se guarda (todas solo-red)', () => {
    const personales = ['/api/v1/sesion', '/api/v1/perfil', '/api/v1/notificaciones', '/api/v1/favoritos', '/api/v1/favoritos/12', '/api/v1/apuntes',
        '/api/v1/apuntes/contenido/N/12', '/api/v1/historial', '/api/v1/foros', '/api/v1/foros/abc/comentarios', '/api/v1/publicaciones', '/api/v1/comunidad/total',
        '/api/v1/asistente', '/api/v1/novedades', '/api/v1/eventos', '/api/v1/estadisticas/uso', '/api/v1/dashboard', '/api/v1/docentes', '/api/v1/estudiantes',
        '/api/v1/contenido', '/api/v1/recomendaciones/recibidas', '/api/v1/diccionario/palabra', '/api/v1/corregir', '/api/v1/salud'];
    for (const ruta of personales) assert.equal(d(ruta), 'solo-red', ruta);
});

test('el catálogo público va red primero con copia de respaldo', () => {
    for (const ruta of ['/api/v1/busqueda?texto=celula&tipo=contenido&pagina=1', '/api/v1/busqueda/total?texto=a', '/api/v1/busqueda/imagen/5', '/api/v1/contenido/N/12', '/api/v1/contenido/T/3', '/api/v1/mentefactos?asignatura=x', '/api/v1/colegio']) {
        assert.equal(d(ruta), 'red-primero', ruta);
    }
    assert.ok(SOLO_CATALOGO.length >= 4);
});

test('los activos versionados se sirven de caché y las navegaciones van red primero', () => {
    for (const ruta of ['/build/assets/app-abc.js', '/tema/tema.123.css', '/app-assets/fonts/x.woff2']) assert.equal(d(ruta), 'precache', ruta);
    for (const ruta of ['/img/logo.png', '/avatars/a.png']) assert.equal(d(ruta), 'red-primero', ruta); // pueden reemplazarse: nunca una copia vieja con red
    assert.equal(d('/contenido/12/N', 'GET', true), 'red-primero');
    assert.equal(d('/mi-perfil', 'GET', true), 'red-primero');
});

test('todo método distinto de GET va solo a la red', () => {
    for (const metodo of ['POST', 'PUT', 'DELETE', 'PATCH']) {
        assert.equal(d('/api/v1/busqueda', metodo), 'solo-red');
        assert.equal(d('/build/assets/a.js', metodo), 'solo-red');
        assert.equal(d('/', metodo, true), 'solo-red');
    }
    assert.equal(d('/api/v1/cosa-desconocida'), 'solo-red');
    assert.equal(d('/otra-cosa.json'), 'solo-red');
});

test('el generador produce un sw.js válido, versionado por el contenido y sin rutas ajenas', () => {
    const raiz = fs.mkdtempSync(path.join(os.tmpdir(), 'sw-'));
    const escribir = (rel, obj) => { fs.mkdirSync(path.dirname(path.join(raiz, rel)), { recursive: true }); fs.writeFileSync(path.join(raiz, rel), JSON.stringify(obj)); };
    escribir('public/build/manifest.json', { 'resources/js/app.js': { file: 'assets/app-1.js', isEntry: true, css: ['assets/app-1.css'] } });
    escribir('public/tema/manifest.json', { css: 'tema.a.css', js: 'tema.a.js' });
    const generar = () => { execFileSync('node', [path.resolve('scripts/generar-sw.mjs'), `--raiz=${raiz}`]); return fs.readFileSync(path.join(raiz, 'public/sw.js'), 'utf8'); };

    const uno = generar();
    assert.doesNotThrow(() => new vm.Script(uno));
    const version = (s) => s.match(/const VERSION = '([0-9a-f]+)'/)[1];
    assert.equal(version(generar()), version(uno), 'misma entrada, misma versión');
    for (const ruta of ['/build/assets/app-1.js', '/build/assets/app-1.css', '/tema/tema.a.css', '/tema/tema.a.js']) assert.ok(uno.includes(ruta), ruta);
    assert.ok(!/sesion|perfil|favoritos|apuntes|notificaciones/.test(uno.replace(/\/\/.*$/gm, '')), 'el worker solo conoce las rutas públicas permitidas');

    escribir('public/tema/manifest.json', { css: 'tema.b.css', js: 'tema.a.js' });
    assert.notEqual(version(generar()), version(uno), 'cambia un archivo: cambia la versión');
    fs.rmSync(raiz, { recursive: true, force: true });
});
