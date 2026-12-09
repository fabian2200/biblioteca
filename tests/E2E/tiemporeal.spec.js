const { test, expect } = require('@playwright/test');
const { vigilar, entrar, apiComo } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

function contarNovedades(page) {
    const marcas = [];
    page.on('request', r => { if (/\/api\/v1\/novedades(\?|$)/.test(r.url())) marcas.push(Date.now()); });
    return marcas;
}

test('una recomendación nueva llega a la campana sin recargar (sondeo adaptativo)', async ({ page, baseURL }) => {
    test.setTimeout(60000);
    const est = await apiComo(baseURL, 'estudiante');
    const doc = await apiComo(baseURL, 'docente');
    const idEstudiante = (await (await est.get('/api/v1/sesion')).json()).id.$oid;
    const fallos = vigilar(page, EXTERNOS);

    await entrar(page, 'estudiante');
    await expect(page.locator('#numero_notificaciones')).toHaveText(/\d+/);
    await page.waitForTimeout(1500); // que termine la carga inicial de la lista

    // La campana vuelve a pedir la lista cuando el resumen cambia: la primera notificación debe ser la nueva.
    const nueva = page.waitForResponse(async r => {
        if (!/\/api\/v1\/notificaciones$/.test(r.url())) return false;
        const lista = await r.json().catch(() => []);
        return Array.isArray(lista) && lista[0] && lista[0].tema === 'E2E tiempo real';
    }, { timeout: 25000 });
    const r = await doc.enviar('POST', '/api/v1/compartir', { ids: [idEstudiante], titulo: 'E2E tiempo real', ruta: 'contenido/1/N' });
    expect(r.status()).toBeLessThan(300);
    await nueva;

    // limpieza: se marcan como leídas las que dejó la prueba
    const lista = await (await est.get('/api/v1/notificaciones')).json();
    for (const n of lista.filter(n => n.tema === 'E2E tiempo real')) await est.enviar('POST', `/api/v1/notificaciones/${n._id.$oid}/leida`);
    expect(fallos).toEqual([]);
    await est.dispose();
    await doc.dispose();
});

test('con la pestaña oculta no se consulta y al volver se consulta de inmediato', async ({ page }) => {
    test.setTimeout(60000);
    const marcas = contarNovedades(page);
    await entrar(page, 'estudiante');
    await expect.poll(() => marcas.length).toBeGreaterThanOrEqual(1);
    await page.evaluate(() => {
        Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'hidden' });
        document.dispatchEvent(new Event('visibilitychange'));
    });
    const alOcultar = marcas.length;
    await page.waitForTimeout(12000);
    expect(marcas.length).toBe(alOcultar);

    await page.evaluate(() => {
        Object.defineProperty(document, 'visibilityState', { configurable: true, get: () => 'visible' });
        document.dispatchEvent(new Event('visibilitychange'));
    });
    await expect.poll(() => marcas.length, { timeout: 3000 }).toBeGreaterThan(alOcultar);
});

test('sin cambios el intervalo del sondeo se espacia', async ({ page }) => {
    test.setTimeout(60000);
    const marcas = contarNovedades(page);
    await entrar(page, 'docente');
    await page.waitForTimeout(40000);
    expect(marcas.length).toBeGreaterThanOrEqual(3);
    const gaps = marcas.slice(1).map((m, i) => m - marcas[i]);
    expect(gaps[1]).toBeGreaterThan(gaps[0] * 1.25); // 10 s → 15 s
    expect(marcas.length).toBeLessThanOrEqual(4);    // con el sondeo fijo de 10 s habría 5 o más en 40 s
});

test('un comentario de otra persona avisa en la comunidad sin recargar', async ({ page, baseURL }) => {
    test.setTimeout(70000);
    const doc = await apiComo(baseURL, 'docente');
    const fallos = vigilar(page, EXTERNOS);
    const crear = await doc.enviar('POST', '/api/v1/publicaciones', { detalle: 'E2E actividad comunidad' });
    expect(crear.status()).toBeLessThan(300);
    const id = (await (await doc.enviar('GET', '/api/v1/publicaciones?pagina=1')).json()).find(p => p.detalle === 'E2E actividad comunidad')._id.$oid;
    try {
        await entrar(page, 'estudiante');
        await page.goto('/mi-comunidad');
        await expect(page.locator('body')).toContainText('E2E actividad comunidad');
        await page.waitForTimeout(1500);
        await expect(page.getByText('Hay comentarios nuevos')).toHaveCount(0);

        expect((await doc.enviar('POST', `/api/v1/publicaciones/${id}/comentarios`, { comentarioTexto: 'E2E comentario ajeno' })).status()).toBeLessThan(300);
        await expect(page.getByText('Hay comentarios nuevos')).toBeVisible({ timeout: 30000 });
        expect(fallos).toEqual([]);
    } finally {
        await doc.enviar('DELETE', `/api/v1/publicaciones/${id}`);
        await doc.dispose();
    }
});
