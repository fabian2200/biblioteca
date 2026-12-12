const { test, expect } = require('@playwright/test');
const { vigilar } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

test('portada: píldora flotante sin cabecera, fondo 3D y buscador utilizable durante la intro', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await page.goto('/');
    await expect(page.locator('body.portada')).toBeAttached();
    // la cabecera clásica (logo pequeño) ya no se ve; las acciones viven en la píldora flotante
    await expect(page.locator('.header-navbar .brand-logo')).toBeHidden();
    await expect(page.getByRole('link', { name: 'Ingresar' })).toBeVisible();
    // el fondo 3D carga de forma diferida (canvas dentro de .portada-escena)
    await expect(page.locator('.portada-escena canvas')).toBeAttached({ timeout: 20000 });
    await expect(page.locator('body.portada-3d')).toBeAttached();
    // el buscador responde aunque la intro no haya terminado
    await page.locator('#speechToText').fill('prueba');
    await page.locator('#speechToText').press('Enter');
    // buscar no cambia de pantalla: la hoja de resultados se abre sobre la portada
    await expect(page).toHaveURL(/\?q=prueba/);
    await expect(page.getByRole('region', { name: /Resultados/ })).toBeVisible();
    await expect(page.locator('body.portada')).toBeAttached();
    expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);
});

test('portada: con "reducir movimiento" no hay canvas y se ve el estado final', async ({ browser }) => {
    const contexto = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1366, height: 800 }, baseURL: test.info().project.use.baseURL });
    const page = await contexto.newPage();
    await page.goto('/');
    await expect(page.locator('body.portada-enfocada')).toBeAttached();
    await expect(page.locator('.portada-escena canvas')).toHaveCount(0);
    await expect(page.locator('#speechToText')).toBeVisible();
    await contexto.close();
});

test('portada: la intro se ve una sola vez por sesión', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('body.portada-intro')).toBeAttached();
    await expect(page.locator('.portada-escena canvas')).toBeAttached({ timeout: 20000 }); // la intro se da por vista cuando la escena ya cargó
    await page.reload();
    await expect(page.locator('body.portada-3d-sin-intro')).toBeAttached({ timeout: 20000 });
    await expect(page.locator('body.portada-intro')).toHaveCount(0);
});

test('portada: /inicio y las rutas desconocidas vuelven a la portada en vez de quedar vacías', async ({ page }) => {
    for (const ruta of ['/inicio', '/esta-ruta-no-existe']) {
        await page.goto(ruta);
        await expect(page).toHaveURL(/\/$/);
        await expect(page.locator('#speechToText')).toBeVisible();
        await expect(page.locator('body.portada')).toBeAttached();
    }
});
