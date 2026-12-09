const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { entrar, apiComo } = require('./ayudas');

// N13: accesibilidad AA medida con axe-core (WCAG 2.0/2.1 A y AA). `PRESUPUESTO` es el máximo de violaciones `serious` por pantalla
// que se acepta (lo que depende del tema de terceros queda anotado como deuda); `critical` siempre debe ser 0.
// `MEDIR=1` imprime el detalle para fijar o bajar el presupuesto.
const PRESUPUESTO = { inicio: 0, resultados: 0, contenido: 0, login: 0, 'estadisticas-uso': 0, 'foros-profesor': 0 };

async function analizar(page, nombre) {
    const r = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa']).analyze();
    const por = (impacto) => r.violations.filter(v => v.impact === impacto);
    if (process.env.MEDIR) {
        const resumen = r.violations.map(v => `${v.impact}:${v.id}(${v.nodes.length})`).join(' ');
        if (process.env.MEDIR === 'colores') {
            const vistos = new Set();
            for (const v of r.violations.filter(x => x.id === 'color-contrast')) {
                for (const n of v.nodes) {
                    const d = n.any[0].data || {};
                    const clave = `${d.fgColor}/${d.bgColor}`;
                    if (!vistos.has(clave)) { vistos.add(clave); console.log(`  COLOR ${nombre} ${d.fgColor} sobre ${d.bgColor} = ${d.contrastRatio} (${d.fontSize}, ${d.fontWeight}) ${n.target.join(' ').slice(0, 70)}`); }
                }
            }
        }
        if (process.env.MEDIR === 'detalle') {
            for (const v of r.violations) console.log(`  ${nombre} ${v.impact} ${v.id}: ${v.nodes.slice(0, 4).map(n => n.target.join(' ') + ' => ' + (n.any[0] ? n.any[0].message.slice(0, 90) : '')).join(' || ')}`);
        }
        console.log(`AXE ${nombre}: critical=${por('critical').length} serious=${por('serious').length} moderate=${por('moderate').length} minor=${por('minor').length} | ${resumen}`);
    }
    if (process.env.MEDIR) return; // modo medición: no falla
    expect(por('critical').map(v => v.id), `${nombre}: violaciones críticas`).toEqual([]);
    expect(por('serious').length, `${nombre}: violaciones serias (${por('serious').map(v => v.id).join(', ')})`).toBeLessThanOrEqual(PRESUPUESTO[nombre]);
}

async function esperar(page) {
    await page.waitForLoadState('networkidle');
    await page.waitForTimeout(500);
}

test('accesibilidad: inicio, resultados, contenido y login (anónimo)', async ({ page, baseURL }) => {
    await page.goto('/');
    await esperar(page);
    await analizar(page, 'inicio');

    await page.goto('/resultado-busqueda/mitosis/contenido/1');
    await esperar(page);
    await analizar(page, 'resultados');

    // Contenido propio de la prueba (se borra al terminar)
    const docente = await apiComo(baseURL, 'docente');
    const borrar = async () => {
        for (const c of await (await docente.enviar('GET', '/api/v1/contenido')).json()) {
            if (/E2E accesibilidad/.test(c.titulo || c.tema || '')) await docente.enviar('DELETE', '/api/v1/contenido/' + c._id.$oid);
        }
    };
    await borrar();
    expect((await docente.enviar('POST', '/api/v1/contenido', { tipo_subida: 'asignatura', tipo_contenido: 'normal', asignatura: 'BIOLOGÍA', grado: '6', tema: 'E2E accesibilidad', contenido: '<p>Texto E2EACCESIBLE para revisar</p>' })).status()).toBe(201);
    try {
        const lista = await (await docente.enviar('GET', '/api/v1/busqueda?texto=E2EACCESIBLE&tipo=contenido&pagina=1')).json();
        const item = lista[0].contenido_busqueda;
        await page.goto(`/contenido/${item.id_contenido}/${item.tipo_contenido}`);
        await esperar(page);
        await analizar(page, 'contenido');
    } finally {
        await borrar();
        await docente.dispose();
    }

    await page.goto('/');
    await page.locator('[data-target="#modalLoginForm"]').first().click();
    await expect(page.locator('#modalLoginForm')).toBeVisible();
    await page.waitForTimeout(600);
    await analizar(page, 'login');
});

test('accesibilidad: pantallas del docente', async ({ page }) => {
    await entrar(page, 'docente');
    await page.goto('/estadisticas-uso');
    await esperar(page);
    await analizar(page, 'estadisticas-uso');
    await page.goto('/foros-profesor');
    await esperar(page);
    await analizar(page, 'foros-profesor');
});

test('modo oscuro: el interruptor lo activa, se recuerda al recargar y sigue cumpliendo AA', async ({ page }) => {
    await page.emulateMedia({ colorScheme: 'light' });
    await page.goto('/');
    await esperar(page);
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'claro');
    await page.locator('#bp-tema').click();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'oscuro');
    await page.reload();
    await esperar(page);
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'oscuro');
    await analizar(page, 'inicio');
    await page.locator('#bp-tema').click();
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'claro');
});

test('modo oscuro: sin preferencia guardada sigue al sistema', async ({ browser }) => {
    const ctx = await browser.newContext({ colorScheme: 'dark' });
    const page = await ctx.newPage();
    await page.goto('/');
    await expect(page.locator('html')).toHaveAttribute('data-tema', 'oscuro');
    await ctx.close();
});

test('móvil 375 px: sin desplazamiento horizontal en las pantallas públicas', async ({ browser }) => {
    const ctx = await browser.newContext({ viewport: { width: 375, height: 812 } });
    const page = await ctx.newPage();
    for (const ruta of ['/', '/resultado-busqueda/mitosis/contenido/1']) {
        await page.goto(ruta);
        await esperar(page);
        // Lo que importa: que la página no se pueda desplazar de lado (el contenido recortado fuera de pantalla no cuenta).
        const desplazamiento = await page.evaluate(() => { window.scrollTo(200, 0); document.scrollingElement.scrollLeft = 200; return Math.max(window.scrollX, document.scrollingElement.scrollLeft); });
        expect(desplazamiento, `${ruta}: se desplaza ${desplazamiento}px a los lados`).toBe(0);
        if (ruta.startsWith('/resultado')) {
            await page.locator('#boton_filtro').evaluate(el => el.click());
            await expect(page.locator('.todo-new-task-sidebar')).toBeVisible();
            const caja = await page.locator('.todo-new-task-sidebar').boundingBox();
            expect(caja.x + caja.width, 'el panel de filtros abierto cabe en la pantalla').toBeLessThanOrEqual(376);
        }
    }
    await ctx.close();
});
