const { test, expect } = require('@playwright/test');
const { apiComo } = require('./ayudas');

// C5/N6 por HTTP real: el PDF del apunte es privado, de nombre único, y solo lo descarga su dueño.
test('el PDF de un apunte solo lo descarga su dueño', async ({ baseURL }) => {
    const est = await apiComo(baseURL, 'estudiante');
    const doc = await apiComo(baseURL, 'docente');
    try {
        for (const a of await (await est.enviar('GET', '/api/v1/apuntes')).json()) {
            if (a.titulo === 'E2E PDF') await est.enviar('DELETE', '/api/v1/apuntes/' + a._id.$oid);
        }
        const g = await est.enviar('POST', '/api/v1/apuntes', { id_contenido: '1', tipo_contenido: 'N', titulo: 'E2E PDF', data: '<p>Apunte E2E</p>', ruta: 'contenido/1/N' });
        expect(g.status()).toBeLessThan(300);
        const apunte = (await (await est.enviar('GET', '/api/v1/apuntes')).json()).find(a => a.titulo === 'E2E PDF');
        expect(apunte, 'el apunte existe').toBeTruthy();

        const r = await est.enviar('POST', '/api/v1/apuntes/pdf', { id: apunte._id.$oid, titulo: 'E2E PDF' });
        expect(r.status()).toBe(200);
        const archivo = await r.json();
        expect(archivo).toMatch(/^apunte_[0-9a-f]{24}_[0-9a-f-]{36}\.pdf$/);

        const propio = await est.enviar('GET', '/api/v1/apuntes/pdf/' + archivo);
        expect(propio.status()).toBe(200);
        expect(propio.headers()['content-type']).toContain('application/pdf');
        expect((await propio.body()).subarray(0, 4).toString()).toBe('%PDF');

        expect((await doc.enviar('GET', '/api/v1/apuntes/pdf/' + archivo)).status()).toBe(404);
        const viejo = await est.enviar('GET', '/pdfgenerados/' + archivo);
        expect(viejo.headers()['content-type'] || '', 'ya no es público').not.toContain('application/pdf');
        await est.enviar('DELETE', '/api/v1/apuntes/' + apunte._id.$oid);
    } finally {
        await est.dispose();
        await doc.dispose();
    }
});
