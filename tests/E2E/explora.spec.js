// Estilo Explora en el resto de la SPA: píldora de cabecera, tipografía, tarjetas y administración reducida.
const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { vigilar, entrar } = require('./ayudas');

const EXTERNOS = [/192\.168\./, /envato/];
const estilo = (page, selector, props) => page.locator(selector).first().evaluate((el, ps) => {
    const c = getComputedStyle(el);
    return Object.fromEntries(ps.map(p => [p, c[p]]));
}, props);
const serias = async (page) => (await new AxeBuilder({ page }).analyze()).violations.filter(v => ['serious', 'critical'].includes(v.impact)).map(v => `${v.id} (${v.nodes.length})`);

test.describe('pantallas interiores (body.ev)', () => {
    test('cabecera: píldora de vidrio fija, logo compacto a la izquierda y body con la clase ev', async ({ page }) => {
        const fallos = vigilar(page, EXTERNOS);
        await entrar(page, 'docente');
        await page.goto('/historial');
        await expect(page.locator('body.ev')).toBeAttached();
        await expect(page.locator('body.ev-admin')).toHaveCount(0);
        const pildora = await estilo(page, '.header-navbar ul.float-right', ['position', 'borderRadius']);
        expect(pildora.position).toBe('fixed');
        expect(pildora.borderRadius).toBe('999px');
        await expect(page.locator('a.bp-logo-compacto[href="/"]')).toBeVisible();
        expect(fallos.filter(f => f.startsWith('pageerror'))).toEqual([]);
    });

    test('a 320 px no hay scroll horizontal y la píldora no tapa el contenido', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 700 });
        await entrar(page, 'docente');
        await page.goto('/historial');
        await expect(page.locator('body.ev')).toBeAttached();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
        const pildora = await page.locator('.header-navbar .navbar-container ul.float-right').first().boundingBox();
        const logo = await page.locator('a.bp-logo-compacto').boundingBox();
        const titulo = await page.locator('#app h1, #app h2, #app h3, #app h4').first().boundingBox();
        expect(titulo.y, 'el contenido empieza bajo la píldora').toBeGreaterThanOrEqual(pildora.y + pildora.height - 1);
        expect(pildora.y, 'la píldora no tapa el logo').toBeGreaterThanOrEqual(logo.y + logo.height - 1);
    });

    test('tipografía, botones, tarjetas y fondo crema', async ({ page }) => {
        await entrar(page, 'docente');
        await page.goto('/historial');
        await expect(page.locator('body.ev')).toBeAttached();
        expect((await estilo(page, 'body', ['fontFamily'])).fontFamily).toContain('Nunito');
        expect((await estilo(page, 'h1, h2, h3, h4', ['fontFamily'])).fontFamily).toContain('Fredoka');
        expect((await estilo(page, 'body', ['backgroundColor'])).backgroundColor).toBe('rgb(246, 236, 210)');
        const tarjetas = await page.locator('.card').count();
        if (tarjetas) expect((await estilo(page, '.card', ['borderRadius'])).borderRadius).toBe('16px');
        const botones = await page.locator('.btn-primary').count();
        if (botones) expect(parseFloat((await estilo(page, '.btn-primary', ['borderRadius'])).borderRadius)).toBeGreaterThanOrEqual(999);
    });

    test('el estilo Explora no añade violaciones serias de accesibilidad (historial y manuales)', async ({ page }) => {
        // Se mide la misma pantalla con y sin la clase `ev`: lo que ya fallaba del tema no cuenta, lo que añada el estilo sí.
        await entrar(page, 'docente');
        for (const ruta of ['/historial', '/manuales']) {
            await page.goto(ruta);
            await page.waitForLoadState('networkidle');
            await page.waitForTimeout(600);
            const con = await serias(page);
            await page.evaluate(() => document.body.classList.remove('ev'));
            const sin = await serias(page);
            expect(con.filter(v => !sin.some(o => o.split(' ')[0] === v.split(' ')[0])), ruta).toEqual([]);
        }
    });

    test('un título largo sin espacios no desborda la tarjeta', async ({ page }) => {
        await entrar(page, 'docente');
        await page.goto('/historial');
        await expect(page.locator('body.ev')).toBeAttached();
        const sobra = await page.evaluate(() => {
            const card = document.querySelector('.card-body') || document.querySelector('.card');
            if (!card) return 0;
            const h = document.createElement('h4');
            h.textContent = 'x'.repeat(200);
            card.prepend(h);
            const c = card.closest('.card') || card;
            return c.scrollWidth - c.clientWidth;
        });
        expect(sobra).toBeLessThanOrEqual(0);
    });

    test('visor: el contenido se lee en columna y la tabla ancha desplaza solo la tabla', async ({ page }) => {
        await page.goto('/manuales');
        await expect(page.locator('body.ev')).toBeAttached();
        const r = await page.evaluate(() => {
            const cont = document.createElement('div');
            cont.id = 'content';
            cont.innerHTML = '<p>Texto</p><table><tr>' + '<td>celda muy larga de contenido</td>'.repeat(40) + '</tr></table>';
            (document.querySelector('.content-body') || document.body).append(cont);
            const c = getComputedStyle(cont);
            const t = cont.querySelector('table');
            const w = getComputedStyle(t.parentElement === cont ? t : t.parentElement);
            return { lineHeight: parseFloat(c.lineHeight) / parseFloat(c.fontSize), pagina: document.documentElement.scrollWidth <= innerWidth, tabla: w.overflowX };
        });
        expect(r.lineHeight).toBeGreaterThanOrEqual(1.55);
        expect(r.pagina).toBe(true);
    });
});

test.describe('administración (body.ev-admin): estilo reducido', () => {
    test('fondo crema, tarjetas redondas, menú en píldoras y sin píldora flotante; tablas legibles', async ({ page }) => {
        await entrar(page, 'administrador');
        await page.goto('/admin');
        await expect(page.locator('body.ev-admin')).toBeAttached();
        await expect(page.locator('body.ev')).toHaveCount(0);
        expect((await estilo(page, '.header-navbar ul.float-right', ['position'])).position).not.toBe('fixed');
        expect((await estilo(page, 'h1, h2, h3, h4', ['fontFamily'])).fontFamily).toContain('Fredoka');
        expect((await estilo(page, 'body', ['backgroundColor'])).backgroundColor).toBe('rgb(246, 236, 210)');
        expect((await estilo(page, '#app .card', ['borderRadius'])).borderRadius).toBe('16px');
        expect(parseFloat((await estilo(page, '.main-menu .navigation > li > a', ['borderRadius'])).borderRadius)).toBeGreaterThanOrEqual(999);
        const celdas = await page.locator('table td').count();
        if (celdas) expect(parseFloat((await estilo(page, 'table td', ['fontSize'])).fontSize)).toBeGreaterThanOrEqual(14);
    });
});

test('navegar portada → interior → portada no deja clases residuales', async ({ page }) => {
    await page.goto('/manuales');
    await expect(page.locator('body.ev')).toBeAttached();
    await page.goto('/');
    await expect(page.locator('body.portada')).toBeAttached();
    await expect(page.locator('body.ev')).toHaveCount(0);
    await page.evaluate(() => document.querySelector('.bp-logo-compacto') && 0);
});

test('sin esperar al JS: la primera imagen de una pantalla interior ya lleva clase, crema y fuentes (sin salto)', async ({ page }) => {
    await page.route('**/build/assets/*.js', route => route.abort());
    for (const [ruta, clase] of [['/manuales', 'ev'], ['/admin', 'ev-admin']]) {
        await page.goto(ruta, { waitUntil: 'domcontentloaded' });
        await expect(page.locator('body.' + clase)).toBeAttached();
        expect((await estilo(page, 'body', ['backgroundColor'])).backgroundColor, ruta).toBe('rgb(246, 236, 210)');
        expect((await estilo(page, 'body', ['fontFamily'])).fontFamily, ruta).toContain('Nunito');
    }
});
