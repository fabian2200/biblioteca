import test from 'node:test';
import assert from 'node:assert/strict';
import { JSDOM } from 'jsdom';

// DOMPurify necesita un DOM: se le da el de jsdom antes de importar el helper.
const { window } = new JSDOM('');
globalThis.window = window;
globalThis.document = window.document;
const { sanear } = await import('../../resources/js/utils/sanear.js');

test('conserva el formato inofensivo del editor', () => {
    assert.equal(sanear('<p><b>ok</b> <em>texto</em></p>'), '<p><b>ok</b> <em>texto</em></p>');
});

test('elimina manejadores de eventos, script y javascript:', () => {
    const limpio = sanear('<p>a</p><img src=x onerror="window.__xss=1"><script>window.__xss=2</script><a href="javascript:window.__xss=3">x</a><svg onload="window.__xss=4"></svg>');
    assert.doesNotMatch(limpio, /onerror|onload|<script|javascript:/i);
    assert.match(limpio, /<p>a<\/p>/);
});

test('iframes solo con https', () => {
    assert.match(sanear('<iframe src="https://www.youtube.com/embed/x"></iframe>'), /<iframe/);
    assert.doesNotMatch(sanear('<iframe src="javascript:alert(1)"></iframe>'), /<iframe/);
    assert.doesNotMatch(sanear('<iframe src="http://x.test"></iframe>'), /<iframe/);
});

test('null e indefinido dan cadena vacía; los enlaces _blank llevan rel seguro', () => {
    assert.equal(sanear(null), '');
    assert.equal(sanear(undefined), '');
    assert.match(sanear('<a href="https://x.test" target="_blank">x</a>'), /rel="noopener noreferrer"/);
});
