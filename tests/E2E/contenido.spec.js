const { test, expect } = require('@playwright/test');
const { vigilar, entrar, apiComo } = require('./ayudas');

const EXTERNOS = [/192\.168\./];

const CONTENIDO = { tipo_subida: 'asignatura', tipo_contenido: 'normal', asignatura: 'BIOLOGÍA', grado: '6', tema: 'E2E Mitosis', contenido: '<p>La mitosis divide la celula E2E</p>' };

test('docente: lista, edita (history.state), busca y elimina contenido', async ({ page, baseURL }) => {
    const docente = await apiComo(baseURL, 'docente');
    for (const c of await (await docente.enviar('GET', '/api/v1/contenido')).json()) {
        if (/E2E/.test(c.titulo || c.tema || '')) await docente.enviar('DELETE', '/api/v1/contenido/' + c._id.$oid);
    }
    expect((await docente.enviar('POST', '/api/v1/contenido', CONTENIDO)).status()).toBe(201);
    const fallos = vigilar(page, EXTERNOS);

    await entrar(page, 'docente');
    await page.goto('/lista-contenido');
    const fila = page.locator('#contenido_registrado_table tbody tr', { hasText: 'E2E Mitosis' });
    await expect(fila).toHaveCount(1);

    // editar: antes la pantalla quedaba vacía (JSON.parse(undefined))
    await fila.locator('a.btn-warning, a[type=button]').nth(1).click();
    await expect(page).toHaveURL(/editar-contenido/);
    const siguiente = page.getByRole('button', { name: /Siguiente/ });
    await siguiente.first().click();
    await page.waitForTimeout(300);
    for (let i = 0; i < 2; i++) { await page.getByRole('button', { name: /Siguiente/ }).locator('visible=true').first().click(); await page.waitForTimeout(300); }
    const titulo = page.locator('input[type=text]:visible').first();
    await expect(titulo).toHaveValue('E2E Mitosis');
    await titulo.fill('E2E Mitosis editada');
    await page.getByRole('button', { name: /Guardar/ }).click();
    await expect(page.locator('.toast-success')).toContainText(/modificado/i);

    // la edición recrea el documento; la lista se refresca y se puede eliminar sin recargar
    await page.goto('/lista-contenido');
    const editada = page.locator('#contenido_registrado_table tbody tr', { hasText: 'E2E Mitosis editada' });
    await expect(editada).toHaveCount(1);
    await editada.locator('a[type=button]').first().click();
    await page.getByRole('button', { name: /Sí, eliminar/ }).click();
    await expect(page.locator('#contenido_registrado_table tbody tr', { hasText: 'E2E Mitosis' })).toHaveCount(0);
    expect(fallos).toEqual([]);
    await docente.dispose();
});
