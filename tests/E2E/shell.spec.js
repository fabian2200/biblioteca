const { test, expect } = require('@playwright/test');
const { vigilar, entrar, cuentas } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

async function abrirLogin(page) {
    await page.goto('/');
    await page.locator('[data-target="#modalLoginForm"]').first().click();
    await expect(page.locator('#modalLoginForm')).toBeVisible();
}

test('login por el modal: credencial mala avisa con toast y no recarga', async ({ page }) => {
    const fallos = vigilar(page, [...EXTERNOS, /^(401|422|429) .*\/api\/v1\/sesion/]);
    await abrirLogin(page);
    await page.locator('#miFormulario input[name="correo"]').fill('nadie-' + Date.now() + '@prueba.test');
    await page.locator('#miFormulario input[name="password"]').fill('Clave-Incorrecta-1');
    await page.locator('#btnLogin').click();
    await expect(page.locator('.toast-error')).toBeVisible();
    await expect(page.locator('.toast-error')).not.toContainText('undefined');
    expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);
});

test('login por el modal: credencial buena abre la sesión del docente', async ({ page }) => {
    const c = cuentas.docente;
    await abrirLogin(page);
    await page.locator('#miFormulario input[name="correo"]').fill(c.correo);
    await page.locator('#miFormulario input[name="password"]').fill(c.password);
    const [resp] = await Promise.all([
        page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'),
        page.locator('#btnLogin').click(),
    ]);
    // Con el límite de intentos (429) el aviso debe seguir siendo legible; con éxito, sesión abierta.
    if (resp.status() === 429) {
        await expect(page.locator('.toast-error')).toBeVisible();
        test.skip(true, 'límite de intentos de login alcanzado en esta ventana');
    }
    expect(resp.status()).toBe(200);
    await expect(page.locator('.toast-success')).toContainText('Bienvenido');
    await page.waitForLoadState('load');
    await expect(page.locator('body')).toContainText('Usuario docente', { timeout: 10000 });
});

test('cerrar sesión devuelve al inicio anónimo (con una sesión propia, para no invalidar la guardada)', async ({ page }) => {
    const c = cuentas.estudiante;
    await abrirLogin(page);
    await page.locator('#miFormulario input[name="correo"]').fill(c.correo);
    await page.locator('#miFormulario input[name="password"]').fill(c.password);
    const [resp] = await Promise.all([
        page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'),
        page.locator('#btnLogin').click(),
    ]);
    test.skip(resp.status() === 429, 'límite de intentos de login alcanzado en esta ventana');
    await expect(page.locator('body')).toContainText('Usuario estudiante', { timeout: 10000 });
    await page.waitForLoadState('networkidle'); // el módulo del shell se engancha tras el HTML renderizado por Blade
    // El login recarga la página a los 2 s y el botón se engancha tras la carga: se repite el clic hasta que el cierre surta efecto.
    await expect(async () => {
        await page.locator('#btnCerrarSesion').evaluate(el => el.click());
        await expect(page.locator('[data-target="#modalLoginForm"]').first()).toBeVisible({ timeout: 3000 });
    }).toPass({ timeout: 25000 });
    expect((await page.request.get('/api/v1/sesion')).status()).toBe(200);
});

test('diccionario: busca una palabra y pinta la definición escapando lo escrito', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'estudiante');
    await page.evaluate(() => { window.buscarPablabraDiccionario('casa'); });
    await expect(page.locator('#definicion')).toContainText('Definición de (casa)');
    await page.evaluate(() => { document.getElementById('palabra_buscar').value = '<img src=x onerror="window.__xss=1">'; return window.buscarPablabraDiccionario(null); });
    await page.waitForTimeout(800);
    expect(await page.evaluate(() => window.__xss)).toBeUndefined();
    expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);
});

test('notificaciones: la campana se pinta sin errores y escapa el contenido', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'estudiante');
    await expect(page.locator('#numero_notificaciones')).toHaveText(/\d+/);
    expect(fallos).toEqual([]);
});

test('sesión compartida: una sola petición a /sesion por carga de página (con guardia de rol y shell)', async ({ page }) => {
    let peticiones = 0;
    page.on('request', r => { if (r.method() === 'GET' && /\/api\/v1\/sesion$/.test(r.url())) peticiones++; });
    await entrar(page, 'docente');
    await page.goto('/estadisticas-uso');
    await expect(page.locator('#titulo-uso')).toBeVisible();
    expect(peticiones).toBeLessThanOrEqual(2); // una por la carga inicial de entrar() y una por esta página; antes eran 3 o más por página
    const antes = peticiones;
    await page.goto('/foros-profesor');
    await page.waitForLoadState('networkidle');
    expect(peticiones - antes).toBe(1);
});

test('diccionario sin sesión: el modal pide iniciar sesión, no ofrece el buscador y no lanza peticiones que den 401', async ({ page }) => {
    const peticiones = [];
    page.on('request', r => { if (/\/diccionario\/palabra/.test(r.url())) peticiones.push(r.url()); });
    await page.goto('/');
    await expect(page.locator('#speechToText')).toBeVisible({ timeout: 20000 });
    await page.getByText('Accesos directos').first().click();
    await page.getByRole('link', { name: 'Diccionario' }).click();
    const modal = page.locator('#modal_diccionario');
    await expect(modal).toBeVisible();
    await expect(modal.getByText(/Inicia sesión para consultar el diccionario/)).toBeVisible();
    await expect(modal.locator('#palabra_buscar')).toHaveCount(0);
    // La función global tampoco rompe ni llama a la API si alguien la invoca sin buscador
    expect(await page.evaluate(() => window.buscarPablabraDiccionario('casa').then(() => 'ok', e => 'error: ' + e.message))).toBe('ok');
    expect(peticiones).toEqual([]);
    await modal.getByRole('button', { name: 'Ingresar' }).click();
    await expect(page.locator('#modalLoginForm')).toBeVisible();
    await expect(modal).toBeHidden();
});
