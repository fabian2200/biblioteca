const { test, expect } = require('@playwright/test');
const { apiComo, cuentas } = require('./ayudas');

// Estas pruebas corren contra el servidor con PWA=true (ver playwright.config.js). localhost es un contexto seguro.

const TITULO = 'E2E PWA sin conexion';

async function contenidoDePrueba(baseURL) {
    const docente = await apiComo(baseURL, 'docente');
    for (const c of await (await docente.enviar('GET', '/api/v1/contenido')).json()) {
        if (new RegExp(TITULO).test(c.titulo || c.tema || '')) await docente.enviar('DELETE', '/api/v1/contenido/' + c._id.$oid);
    }
    const r = await docente.enviar('POST', '/api/v1/contenido', { tipo_subida: 'asignatura', tipo_contenido: 'normal', asignatura: 'BIOLOGÍA', grado: '6', tema: TITULO, contenido: '<p>Texto guardado para leer sin red E2EPWA</p>' });
    expect(r.status()).toBe(201);
    const lista = await (await docente.enviar('GET', '/api/v1/busqueda?texto=E2EPWA&tipo=contenido&pagina=1')).json();
    const hallado = lista.find(x => (x.contenido_busqueda || {}).titulo === TITULO);
    expect(hallado, 'el contenido de prueba aparece en la búsqueda').toBeTruthy();
    const limpiar = async () => {
        for (const c of await (await docente.enviar('GET', '/api/v1/contenido')).json()) {
            if (new RegExp(TITULO).test(c.titulo || c.tema || '')) await docente.enviar('DELETE', '/api/v1/contenido/' + c._id.$oid);
        }
        await docente.dispose();
    };

    return { id: hallado.contenido_busqueda.id_contenido, tipo: hallado.contenido_busqueda.tipo_contenido, limpiar };
}

async function esperarWorker(page) {
    await page.evaluate(() => navigator.serviceWorker.ready.then(() => true));
    await page.reload(); // la primera carga aún no estaba controlada: la segunda ya pasa por el worker
    await page.waitForFunction(() => !!navigator.serviceWorker.controller);
    await page.waitForLoadState('networkidle');
}

test('el service worker se registra y un contenido ya visitado se lee sin conexión', async ({ page, context, baseURL }) => {
    const c = await contenidoDePrueba(baseURL);
    try {
        const url = `/contenido/${c.id}/${c.tipo}`;
        await page.goto(url);
        await esperarWorker(page);
        await expect(page.locator('body')).toContainText('E2EPWA');

        await context.setOffline(true);
        await page.reload();
        await expect(page.locator('body')).toContainText('E2EPWA', { timeout: 15000 });

        // sin conexión, una página que nunca se visitó con datos propios no muestra nada ajeno ni rompe
        await page.goto('/mi-perfil');
        await expect(page.locator('body')).not.toContainText('undefined');
    } finally {
        await context.setOffline(false);
        await c.limpiar();
    }
});

test('el worker nunca guarda la API personal y al cerrar sesión olvida lo consultado', async ({ page, baseURL }) => {
    const c = await contenidoDePrueba(baseURL);
    try {
        const est = cuentas.estudiante;
        await page.goto('/');
        await page.locator('[data-target="#modalLoginForm"]').first().click();
        await page.locator('#miFormulario input[name="correo"]').fill(est.correo);
        await page.locator('#miFormulario input[name="password"]').fill(est.password);
        const [resp] = await Promise.all([
            page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'),
            page.locator('#btnLogin').click(),
        ]);
        test.skip(resp.status() === 429, 'límite de intentos de login alcanzado en esta ventana');
        await expect(page.locator('body')).toContainText('Usuario estudiante', { timeout: 10000 });
        await page.goto(`/contenido/${c.id}/${c.tipo}`);
        await esperarWorker(page);
        await page.goto('/mis-favoritos'); // pide la API personal con el worker activo
        await page.waitForLoadState('networkidle');

        const guardadas = () => page.evaluate(async () => {
            const urls = [];
            for (const nombre of await caches.keys()) for (const r of await (await caches.open(nombre)).keys()) urls.push(`${nombre} ${new URL(r.url).pathname}`);
            return urls;
        });
        const antes = await guardadas();
        expect(antes.some(u => u.startsWith('datos-catalogo') && u.includes(`/api/v1/contenido/${c.tipo}/${c.id}`))).toBe(true);
        for (const prohibida of ['/api/v1/sesion', '/api/v1/favoritos', '/api/v1/perfil', '/api/v1/notificaciones', '/api/v1/novedades']) {
            expect(antes.filter(u => u.includes(prohibida)), prohibida).toEqual([]);
        }

        await page.waitForLoadState('networkidle');
        await page.locator('#btnCerrarSesion').evaluate(el => el.click());
        await expect(page.locator('[data-target="#modalLoginForm"]').first()).toBeVisible({ timeout: 10000 });
        // Tras cerrar sesión no queda ninguna respuesta de la API (las imágenes públicas de la página de inicio pueden volver a guardarse).
        await expect.poll(async () => (await guardadas()).filter(u => u.includes('/api/v1/')).length, { timeout: 10000 }).toBe(0);
    } finally {
        await c.limpiar();
    }
});

test('con PWA apagado (servidor principal) no hay manifiesto ni registro', async ({ page, baseURL }) => {
    const principal = baseURL.replace(/:(\d+)$/, (_, p) => ':' + (Number(p) - 1));
    await page.goto(principal + '/');
    await expect(page.locator('link[rel=manifest]')).toHaveCount(0);
    await page.waitForLoadState('networkidle');
    expect(await page.evaluate(async () => (await navigator.serviceWorker.getRegistrations()).length)).toBe(0);
});
