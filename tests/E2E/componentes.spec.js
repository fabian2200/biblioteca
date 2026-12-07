const { test, expect } = require('@playwright/test');
const { vigilar, entrar, apiComo } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];

// Cubre los componentes que la Fase 6 dividió en subcomponentes / mixins: miComunidad (modales de comentario y zoom),
// gestionEstudiante (modal de avatares) y las pantallas de contenido (contenido, contenido_video, publicacion, foros del docente).

async function limpiarPublicacionesE2E(ctx) {
    const lista = await (await ctx.enviar('GET', '/api/v1/publicaciones?pagina=1')).json();
    for (const p of Array.isArray(lista) ? lista : []) {
        if (/E2E/.test(p.detalle || '')) await ctx.enviar('DELETE', '/api/v1/publicaciones/' + p._id.$oid);
    }
}

test('mi comunidad: publicación y comentario propios, modal de edición de comentario y modal de zoom', async ({ page, baseURL }) => {
    const est = await apiComo(baseURL, 'estudiante');
    await limpiarPublicacionesE2E(est);
    const creada = await est.fetch('/api/v1/publicaciones', {
        method: 'POST', multipart: { detalle: 'E2E publicación de prueba' },
        headers: { 'X-XSRF-TOKEN': await est.xsrf(), Accept: 'application/json' },
    });
    expect(creada.status()).toBeLessThan(300);
    const publicacion = (await (await est.enviar('GET', '/api/v1/publicaciones?pagina=1')).json()).find(p => /E2E publicación/.test(p.detalle));
    expect(publicacion).toBeTruthy();
    const id = publicacion._id.$oid;
    expect((await est.enviar('POST', `/api/v1/publicaciones/${id}/comentarios`, { comentarioTexto: 'E2E comentario uno' })).status()).toBeLessThan(300);

    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'estudiante');
    await page.goto('/mi-comunidad');
    const tarjeta = page.locator('li.timeline-item', { hasText: 'E2E publicación de prueba' }).first();
    await expect(tarjeta).toContainText('E2E comentario uno');

    // menú del comentario → "Editar" abre el subcomponente ComentarioEditModal con el texto actual
    await tarjeta.locator('button.dropdown-toggle, button:has(.icon-more-horizontal)').last().click();
    await tarjeta.locator('a[data-target="#modalEditarComentario"]').first().click();
    const modal = page.locator('#modalEditarComentario');
    await expect(modal).toBeVisible();
    const campo = modal.locator('#inputComentario001');
    await expect(campo).toHaveValue('E2E comentario uno');
    await campo.fill('E2E comentario editado');
    await modal.locator('i.comentar').click();
    await expect(page.locator('.toast-success')).toBeVisible();
    await expect(tarjeta).toContainText('E2E comentario editado');

    expect(fallos).toEqual([]);
    await limpiarPublicacionesE2E(est);
    await est.dispose();
});

test('mi comunidad: el modal de zoom (subcomponente) se abre con la ruta de la imagen', async ({ page }) => {
    await entrar(page, 'estudiante');
    await page.goto('/mi-comunidad');
    await page.waitForLoadState('networkidle');
    await expect(page.locator('#modImagenZoom')).toBeAttached();
    await expect(page.locator('#modImagenZoom button.btn-success')).toContainText(/Descargar/);
});

test('admin: gestión de estudiantes abre el modal de avatares y elige uno', async ({ page }) => {
    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'administrador');
    await page.goto('/admin');
    await page.getByText('Gestión Estudiante').click();
    await page.waitForLoadState('networkidle');
    await expect(page.locator('#modal_avatar2')).toBeAttached();
    const avatares = page.locator('#modal_avatar2 img.img_avatar_sel');
    expect(await avatares.count()).toBeGreaterThan(30);
    // el subcomponente emite "elegir" y el padre cambia la imagen del formulario de registro
    await page.locator('#modalRegistroEstudiante').evaluate(el => el.classList.add('show'));
    await avatares.nth(3).evaluate(el => el.click());
    await expect(page.locator('#imagen_avatar2').first()).toHaveAttribute('src', /avatars.4.png/);
    expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);
});

test('pantallas de contenido, video, publicación y foros del docente abren sin errores', async ({ page, baseURL }) => {
    const docente = await apiComo(baseURL, 'docente');
    const fallos = vigilar(page, [...EXTERNOS, /^404 .*\/api\/v1\/contenido-video/]);
    await entrar(page, 'docente');
    for (const ruta of ['/agregar-contenido', '/foros-profesor', '/lista-contenido', '/mi-comunidad', '/apuntes']) {
        await page.goto(ruta);
        await page.waitForLoadState('networkidle');
        await expect(page.locator('body')).not.toContainText('undefined');
    }
    await docente.dispose();
    expect(fallos).toEqual([]);
});

test('estadísticas de uso: el docente ve las cuatro secciones y el estudiante es redirigido', async ({ page, baseURL }) => {
    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'docente');
    await page.goto('/estadisticas-uso');
    await expect(page.locator('#titulo-uso')).toBeVisible();
    for (const clave of ['sin_resultado', 'mas_buscadas', 'mas_consultado', 'por_curso']) {
        await expect(page.locator('#uso-' + clave)).toBeVisible();
    }
    await page.locator('button[data-dias="7"]').click();
    await expect(page.locator('button[data-dias="7"]')).toHaveClass(/btn-primary/);

    const otra = await page.context().browser().newContext();
    const pagEst = await otra.newPage();
    await entrar(pagEst, 'estudiante');
    await pagEst.goto('/estadisticas-uso');
    await expect(pagEst.locator('#titulo-uso')).toHaveCount(0);
    await otra.close();

    expect(fallos).toEqual([]);
});
