const { test, expect } = require('@playwright/test');
const { vigilar } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

test('búsqueda anónima: escribe, busca y llega a resultados sin errores', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await page.goto('/');
    const campo = page.getByPlaceholder('Ingresa la palabra clave...');
    await campo.fill('mitosis');
    await campo.press('Enter');
    await expect(page).toHaveURL(/resultado-busqueda\/mitosis/);
    await page.waitForLoadState('networkidle');
    await expect(page.locator('body')).not.toContainText('undefined');
    expect(fallos).toEqual([]);
});
