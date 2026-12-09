const { test, expect } = require('@playwright/test');
const { vigilar, entrar, apiComo } = require('./ayudas');

const EXTERNOS = [/192\.168\./];

test('un foro ajeno (403) avisa y vuelve a la lista sin romper la pantalla', async ({ page, baseURL }) => {
    const docente = await apiComo(baseURL, 'docente');
    const creado = await docente.enviar('POST', '/api/v1/foros', { ids: [], titulo: 'E2E foro ajeno', descripcion: '<p>x</p>', id_contenido: 1, tipo_contenido: 'N', ruta: 'contenido/1/N' });
    // ids vacío no es válido: se usa otro estudiante inexistente → 422; el foro se crea con el propio docente como único miembro
    const lista = await (await docente.enviar('GET', '/api/v1/foros?tipo=profesor')).json();
    let foro = lista.find(f => f.titulo === 'E2E foro ajeno');
    if (!foro) {
        const otros = await (await docente.enviar('GET', '/api/v1/comunidad/usuarios')).json();
        const admin = otros.find(u => u.tipo_registro === 'administrador');
        const r = await docente.enviar('POST', '/api/v1/foros', { ids: [admin._id.$oid], titulo: 'E2E foro ajeno', descripcion: '<p>x</p>', id_contenido: 1, tipo_contenido: 'N', ruta: 'contenido/1/N' });
        expect(r.status()).toBe(201);
        foro = (await (await docente.enviar('GET', '/api/v1/foros?tipo=profesor')).json()).find(f => f.titulo === 'E2E foro ajeno');
    }
    expect(foro).toBeTruthy();

    const fallos = vigilar(page, [...EXTERNOS, /^403 .*\/api\/v1\/(foros\/|novedades)/]);
    await entrar(page, 'estudiante');
    await page.goto('/foro/' + foro._id.$oid);
    await expect(page).toHaveURL(/\/foros$/);
    await expect(page.locator('.toast-error')).toContainText(/.+/);
    await expect(page.locator('.toast-error')).not.toContainText('undefined');
    expect(fallos).toEqual([]);
    await docente.enviar('DELETE', '/api/v1/foros/' + foro._id.$oid); // no deja datos en la base de desarrollo
    await docente.dispose();
});

test('token CSRF caduco: el POST/DELETE se recupera solo', async ({ page }) => {
    await entrar(page, 'estudiante');
    // sesión caducada en el servidor pero la pestaña sigue abierta con su token viejo
    await page.goto('/mis-favoritos');
    await page.waitForLoadState('networkidle');
    const peticiones = [];
    page.on('response', r => { if (/\/api\/v1\/(favoritos|sesion)/.test(r.url()) && r.request().method() !== 'GET' || /\/api\/v1\/sesion/.test(r.url())) peticiones.push(`${r.request().method()} ${r.status()} ${new URL(r.url()).pathname}`); });
    // El nombre de la cookie depende de APP_NAME (laravel_session en local, biblioped_session con .env.example).
    await page.context().clearCookies({ name: /_session$/ });
    await page.getByText('Borrar datos de').first().click();
    await page.getByRole('button', { name: /Sí, borrar/ }).click();
    await expect.poll(() => peticiones.join('|')).toMatch(/DELETE 419 .*GET 200 \/api\/v1\/sesion.*DELETE (200|401)/);
});

test('recargar una URL profunda abre la pantalla correcta', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await page.goto('/banco-mentefactos');
    await expect(page.locator('body')).toContainText(/banco de mentefactos/i);
    await page.reload();
    await expect(page.locator('body')).toContainText(/banco de mentefactos/i);
    await page.goto('/manuales');
    await expect(page.locator('body')).toContainText(/manuales de uso/i);
    expect(fallos).toEqual([]);
});

test('rutas de rol: sin sesión vuelve al inicio, con rol insuficiente va a sitioProhibido', async ({ page }) => {
    await page.goto('/');
    await page.evaluate(() => window.history.pushState({}, '', '/admin'));
    await page.goto('/admin');
    await expect(page).toHaveURL(/\/$/);
    await entrar(page, 'estudiante');
    for (const ruta of ['/admin', '/dashboard', '/lista-contenido']) {
        await page.goto(ruta);
        await expect(page).toHaveURL(/sitioProhibido/);
    }
    await page.goto('/foros');
    await expect(page).toHaveURL(/\/foros$/);
});
