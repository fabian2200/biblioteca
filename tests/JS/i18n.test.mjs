import test from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { i18n, t } from '../../resources/js/i18n/index.js';

const raiz = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../../resources/js');
const es = JSON.parse(fs.readFileSync(path.join(raiz, 'i18n/es.json'), 'utf8'));
const en = JSON.parse(fs.readFileSync(path.join(raiz, 'i18n/en.json'), 'utf8'));

const claves = (obj, prefijo = '') => Object.entries(obj).flatMap(([k, v]) => (typeof v === 'object' ? claves(v, prefijo + k + '.') : [prefijo + k]));

function archivos(dir) {
    return fs.readdirSync(dir, { withFileTypes: true }).flatMap(e => {
        const ruta = path.join(dir, e.name);
        if (e.isDirectory()) return e.name === 'i18n' ? [] : archivos(ruta);
        return /\.(vue|js|ts)$/.test(e.name) ? [ruta] : [];
    });
}

test('toda clave usada con t()/$t()/keypath existe en es.json', () => {
    const existentes = new Set(claves(es));
    const usadas = [];
    for (const f of archivos(raiz)) {
        const texto = fs.readFileSync(f, 'utf8');
        for (const m of texto.matchAll(/(?:\$t|\bt)\(\s*['"]([a-zA-Z_]+(?:\.[a-zA-Z_]+)+)['"]/g)) usadas.push([f, m[1]]);
        for (const m of texto.matchAll(/keypath="([^"]+)"/g)) usadas.push([f, m[1]]);
    }
    assert.ok(usadas.length >= 10, 'se esperaban varias claves en uso, hubo ' + usadas.length);
    const faltan = usadas.filter(([, k]) => !existentes.has(k)).map(([f, k]) => `${path.basename(f)}: ${k}`);
    assert.deepEqual(faltan, []);
});

test('en.json no tiene claves que falten en es.json', () => {
    const base = new Set(claves(es));
    assert.deepEqual(claves(en).filter(k => !base.has(k)), []);
});

test('con locale en una clave solo presente en español cae a español, nunca a la clave', () => {
    i18n.global.locale.value = 'en';
    try {
        assert.equal(t('uso.titulo'), 'Usage statistics');
        assert.equal(t('uso.cargando'), 'Cargando…');
        assert.equal(t('admin.menu.inicio'), 'Inicio');
    } finally {
        i18n.global.locale.value = 'es';
    }
});

test('interpolación de parámetros', () => {
    assert.equal(t('notificaciones.recomendacion.cuerpo', { profesor: 'Ana &amp; Luis' }), 'El docente <strong>Ana &amp; Luis</strong> te ha recomendado un contenido.');
    assert.equal(t('uso.ultimosDias', { dias: 7 }), 'Últimos 7 días');
});
