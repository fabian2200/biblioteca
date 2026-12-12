const { test, expect } = require('@playwright/test');
const { vigilar } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

test('búsqueda anónima: escribe, busca y llega a resultados sin errores', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await page.goto('/');
    const campo = page.getByPlaceholder('Ingresa la palabra clave...');
    await campo.fill('mitosis');
    await campo.press('Enter');
    await expect(page).toHaveURL(/\?q=mitosis/);
    await expect(page.getByRole('region', { name: /Resultados/ })).toBeVisible();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('body')).not.toContainText('undefined');
    expect(fallos).toEqual([]);
});

test('«¿Quisiste decir…?»: ante un empate propone la palabra y repite la búsqueda al pulsarla', async ({ page }) => {
    // El servidor de pruebas no tiene el índice del corrector: se simula su respuesta (empate entre dos palabras).
    await page.route('**/api/v1/corregir', route => route.fulfill({
        status: 200,
        contentType: 'application/json',
        body: JSON.stringify({ texto_corregido: 'suello', cambios: [{ original: 'suello', sugerencias: ['sello', 'suelo'], aplicado: false }] }),
    }));
    const consultas = [];
    page.on('request', r => { if (r.url().includes('/api/v1/busqueda?')) consultas.push(new URL(r.url()).searchParams.get('texto')); });

    await page.goto('/?q=suello');
    const sugerencia = page.locator('#sugerencia-ortografica');
    await expect(sugerencia).toContainText('¿Quisiste decir sello?');

    await page.route('**/api/v1/corregir', route => route.fulfill({
        status: 200, contentType: 'application/json', body: JSON.stringify({ texto_corregido: 'sello', cambios: [] }),
    }));
    await sugerencia.getByRole('link').click();

    await expect(page.locator('#sugerencia-ortografica')).toHaveCount(0);
    await expect.poll(() => consultas.includes('sello')).toBe(true);
});
