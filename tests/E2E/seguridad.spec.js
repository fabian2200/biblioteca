const { test, expect } = require('@playwright/test');
const { vigilar, entrar, apiComo } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];
const MALICIOSO = '<p>texto E2E visible</p><img src=x onerror="window.__xss=(window.__xss||0)+1"><script>window.__xss=(window.__xss||0)+1</script><a href="javascript:window.__xss=9">enlace</a><svg onload="window.__xss=7"></svg>';

test('HTML malicioso en la descripción de un foro no ejecuta script (DOMPurify)', async ({ page, baseURL }) => {
    const docente = await apiComo(baseURL, 'docente');
    const otros = await (await docente.enviar('GET', '/api/v1/comunidad/usuarios')).json();
    const adminId = otros.find(u => u.tipo_registro === 'administrador')._id.$oid;
    const lista = await (await docente.enviar('GET', '/api/v1/foros?tipo=profesor')).json();
    for (const f of lista.filter(f => f.titulo === 'E2E foro XSS')) await docente.enviar('DELETE', '/api/v1/foros/' + f._id.$oid);
    const r = await docente.enviar('POST', '/api/v1/foros', { ids: [adminId], titulo: 'E2E foro XSS', descripcion: MALICIOSO, id_contenido: 1, tipo_contenido: 'N', ruta: 'contenido/1/N' });
    expect(r.status(), await r.text()).toBe(201);
    const foro = (await (await docente.enviar('GET', '/api/v1/foros?tipo=profesor')).json()).find(f => f.titulo === 'E2E foro XSS');
    expect(foro).toBeTruthy();

    const fallos = vigilar(page, EXTERNOS);
    await entrar(page, 'docente');
    await page.goto('/foro/' + foro._id.$oid);
    await expect(page.locator('body')).toContainText('texto E2E visible');
    await page.waitForTimeout(800);
    expect(await page.evaluate(() => window.__xss)).toBeUndefined();
    expect(await page.locator('#app img[onerror], #app svg[onload], #app a[href^="javascript"]').count()).toBe(0);
    expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);

    await docente.enviar('DELETE', '/api/v1/foros/' + foro._id.$oid);
    await docente.dispose();
});

test('teclado: el menú del admin y los avatares se activan con Enter', async ({ page }) => {
    await entrar(page, 'administrador');
    await page.goto('/admin');
    const gestion = page.getByRole('link', { name: /Gestión Estudiante/ });
    await gestion.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#modal_avatar2')).toBeAttached();
    await page.evaluate(() => window.$('#modal_avatar2').modal('show'));
    await expect(page.locator('#modal_avatar2')).toBeVisible();
    const avatar = page.locator('#modal_avatar2 img.img_avatar_sel').nth(2);
    await expect(avatar).toHaveAttribute('tabindex', '0');
    await avatar.focus();
    await page.keyboard.press('Enter');
    await expect(page.locator('#imagen_avatar2').first()).toHaveAttribute('src', /avatars.3.png/);
});
