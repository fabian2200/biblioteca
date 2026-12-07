const { test, expect } = require('@playwright/test');
const { vigilar, entrar } = require('./ayudas');

// El corrector ortográfico externo (192.168.1.80) puede no estar disponible: no es de la app.
const EXTERNOS = [/192\.168\./, /envato/];

test('portada anónima carga sin errores', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await page.goto('/');
    await expect(page.getByPlaceholder('Ingresa la palabra clave...')).toBeVisible();
    expect(fallos).toEqual([]);
});

for (const perfil of ['estudiante', 'docente', 'administrador']) {
    test(`login de ${perfil} y páginas propias sin 4xx/5xx inesperados`, async ({ page }) => {
        const fallos = vigilar(page, EXTERNOS);
        await entrar(page, perfil);
        await expect(page.locator('body')).toContainText(`Usuario ${perfil}`);
        const rutas = { estudiante: ['/apuntes', '/mis-favoritos', '/historial', '/foros'], docente: ['/apuntes', '/lista-contenido', '/foros-profesor'], administrador: ['/admin', '/dashboard'] }[perfil];
        for (const ruta of rutas) {
            await page.goto(ruta);
            await page.waitForLoadState('networkidle');
        }
        expect(fallos).toEqual([]);
    });
}
