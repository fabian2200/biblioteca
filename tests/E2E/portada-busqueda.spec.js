const { test, expect } = require('@playwright/test');
const AxeBuilder = require('@axe-core/playwright').default;
const { vigilar } = require('./ayudas');
const { simularBusqueda, cuentaBusquedas, contenido } = require('./ayudas-busqueda');

const EXTERNOS = [/192\.168\./, /envato/];
const hoja = page => page.getByRole('region', { name: /Resultados/ });

async function buscar(page, texto) {
    const campo = page.getByPlaceholder('Ingresa la palabra clave...');
    await campo.fill(texto);
    await campo.press('Enter');
}

test.describe('hoja de resultados en la portada', () => {
    test('buscar no cambia de pantalla: la ruta sigue en / y la hoja lista los resultados', async ({ page }) => {
        const fallos = vigilar(page, EXTERNOS);
        await simularBusqueda(page);
        await page.goto('/');
        await buscar(page, 'células');
        await expect(hoja(page)).toBeVisible();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        await expect(hoja(page).getByText('Título de contenido 3')).toBeVisible();
        expect(new URL(page.url()).pathname).toBe('/');
        expect(new URL(page.url()).searchParams.get('q')).toBe('células');
        await expect(hoja(page)).toContainText('3 resultados');
        expect(fallos).toEqual([]);
    });

    test('texto vacío o solo espacios: aviso y la URL no cambia', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/');
        await buscar(page, '   ');
        await expect(page.locator('.toast-message')).toContainText('¡Debe escribir algo para buscar!');
        expect(new URL(page.url()).search).toBe('');
        await expect(hoja(page)).toHaveCount(0);
        expect(cuentaBusquedas(sim)).toBe(0);
    });

    test('sin resultados: mensaje de vacío dentro de la hoja', async ({ page }) => {
        await simularBusqueda(page, { datos: { contenido: [], videos: [], imagenes: [], metafactos: [] }, total: { numero_registros: 0, paginas_consulta: 1 } });
        await page.goto('/');
        await buscar(page, 'zzz');
        await expect(hoja(page)).toContainText('No se han encontrado resultados para tu búsqueda');
        await expect(page.locator('.portada-libro')).toHaveCount(0);
    });

    test('paginación: pulsar 2 pide la página 2 y cambia p sin añadir historial', async ({ page }) => {
        const sim = await simularBusqueda(page, { total: { numero_registros: 25, paginas_consulta: 3 } });
        await page.goto('/');
        await buscar(page, 'células');
        const pag = hoja(page).getByRole('navigation');
        await expect(pag).toBeVisible();
        const largo = await page.evaluate(() => history.length);
        await pag.getByRole('button', { name: '2', exact: true }).click();
        await expect.poll(() => new URL(page.url()).searchParams.get('p')).toBe('2');
        expect(sim.peticiones.some(p => p.startsWith('busqueda:contenido:2'))).toBe(true);
        expect(await page.evaluate(() => history.length)).toBe(largo);
        // el paginador y el contador siguen ahí para ir a la 3 o volver a la 1
        await expect(pag.getByRole('button', { name: '3', exact: true })).toBeVisible();
        await expect(hoja(page)).toContainText('25 resultados');
    });
});

test.describe('tipos y filtros', () => {
    test('cambiar a Imágenes pide tipo=imagenes, pinta la rejilla y «atrás» vuelve a contenido', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/');
        await buscar(page, 'células');
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        await hoja(page).getByRole('tab', { name: 'Imágenes' }).click();
        await expect.poll(() => new URL(page.url()).searchParams.get('tipo')).toBe('imagenes');
        await expect(hoja(page).locator('.imagen_busqueda')).toHaveCount(3);
        expect(sim.peticiones.some(p => p.startsWith('busqueda:imagenes:1'))).toBe(true);
        await page.goBack();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        expect(new URL(page.url()).searchParams.get('tipo')).toBeNull();
    });

    test('videos con filtro de grado: va a busqueda y a total, y a la URL', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/?q=celulas&tipo=videos');
        await expect(hoja(page).getByText('Video 1')).toBeVisible();
        await hoja(page).getByLabel('Grado').selectOption('7');
        await hoja(page).getByRole('button', { name: 'Aplicar filtros' }).click();
        await expect.poll(() => new URL(page.url()).searchParams.get('grado')).toBe('7');
        await expect.poll(() => sim.peticiones.filter(p => p === 'busqueda:videos:1:7' || p === 'total:videos:7').length).toBe(2);
        await hoja(page).getByRole('tab', { name: 'Imágenes' }).click();
        await expect(hoja(page).getByLabel('Grado')).toHaveCount(0);
        expect(sim.peticiones.filter(p => p.startsWith('busqueda:imagenes')).every(p => p.endsWith(':no'))).toBe(true);
        expect(new URL(page.url()).searchParams.get('grado')).toBeNull();
    });

    test('«Mostrar más…» pide la página 2 sin llamar al corrector y mentefactos llega al final', async ({ page }) => {
        const sim = await simularBusqueda(page, { pagina2: { metafactos: [] } });
        await page.goto('/?q=celulas&tipo=metafactos');
        await expect(hoja(page).locator('.imagen_busqueda')).toHaveCount(3);
        const corrector = sim.peticiones.filter(p => p === 'corregir').length;
        await hoja(page).getByRole('button', { name: 'Mostrar más...' }).click();
        await expect(hoja(page)).toContainText('Parece que llegaste al final...');
        expect(sim.peticiones.some(p => p.startsWith('busqueda:metafactos:2'))).toBe(true);
        expect(sim.peticiones.filter(p => p === 'corregir').length).toBe(corrector);
    });
});

test('teclado: las flechas mueven el foco entre pestañas y Intro activa, sin perder el foco al cargar', async ({ page }) => {
    await simularBusqueda(page, { retrasoMs: 200 });
    await page.goto('/?q=celulas');
    await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
    await hoja(page).getByRole('tab', { name: 'Contenido' }).focus();
    await page.keyboard.press('ArrowRight');
    await expect(hoja(page).getByRole('tab', { name: 'Imágenes' })).toBeFocused();
    expect(new URL(page.url()).searchParams.get('tipo')).toBeNull();
    await page.keyboard.press('Enter');
    await expect.poll(() => new URL(page.url()).searchParams.get('tipo')).toBe('imagenes');
    await expect(hoja(page).locator('.imagen_busqueda')).toHaveCount(3);
    await expect(hoja(page).getByRole('tab', { name: 'Imágenes' })).toBeFocused();
    await page.keyboard.press('ArrowRight');
    await expect(hoja(page).getByRole('tab', { name: 'Videos' })).toBeFocused();
});

test.describe('animación y logo', () => {
    test('durante la espera hay 3 libros; al llegar los datos desaparecen, el logo queda en la esquina y la escena en reposo', async ({ page }) => {
        await simularBusqueda(page, { retrasoMs: 1500 });
        await page.goto('/');
        await expect(page.locator('.portada-escena canvas')).toBeAttached({ timeout: 20000 });
        await buscar(page, 'células');
        // La hoja se abre en cuanto se busca y los libros saltan DENTRO de ella (no flotan sobre la portada)
        await expect(hoja(page)).toBeVisible();
        await expect(hoja(page).locator('.portada-libro')).toHaveCount(3);
        await expect(page.locator('#fondo > .portada-libros')).toHaveCount(0);
        await expect(page.locator('body')).toHaveClass(/portada-buscando/);
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible({ timeout: 10000 });
        await expect(page.locator('.portada-libro')).toHaveCount(0);
        await expect(page.locator('body')).toHaveClass(/portada-resultados/);
        const caja = await page.locator('#img_logo_biblioped').boundingBox();
        expect(caja.x).toBeLessThan(200);
        expect(caja.y).toBeLessThan(120);
        await expect(page.locator('.portada-escena')).toHaveAttribute('data-reposo', '1');
    });

    test('con "reducir movimiento" no hay libros ni viaje y la hoja aparece sin esperar', async ({ browser }) => {
        const contexto = await browser.newContext({ reducedMotion: 'reduce', viewport: { width: 1366, height: 800 }, baseURL: test.info().project.use.baseURL });
        const page = await contexto.newPage();
        await simularBusqueda(page, { retrasoMs: 300 });
        await page.goto('/');
        await buscar(page, 'células');
        await expect(page.locator('.portada-libro')).toHaveCount(0);
        await expect(page.locator('body')).not.toHaveClass(/portada-buscando/);
        await expect(hoja(page)).toBeVisible();
        await contexto.close();
    });

    test('error de la API: la hoja muestra el error, «Reintentar» repite la petición y no quedan libros', async ({ page }) => {
        const sim = await simularBusqueda(page, { estado: 500 });
        await page.goto('/');
        await buscar(page, 'células');
        await expect(hoja(page)).toContainText('No se pudo completar la búsqueda.', { timeout: 10000 });
        await expect(page.locator('.portada-libro')).toHaveCount(0);
        const antes = cuentaBusquedas(sim);
        sim.estado = 200;
        await hoja(page).getByRole('button', { name: 'Reintentar' }).click();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        expect(cuentaBusquedas(sim)).toBeGreaterThan(antes);
    });

    test('dos Enter seguidos generan una sola búsqueda', async ({ page }) => {
        const sim = await simularBusqueda(page, { retrasoMs: 300 });
        await page.goto('/');
        const campo = page.getByPlaceholder('Ingresa la palabra clave...');
        await campo.fill('células');
        await campo.press('Enter');
        await campo.press('Enter');
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible({ timeout: 10000 });
        expect(cuentaBusquedas(sim)).toBe(1);
    });

    test('entrada directa con ?q= abre la hoja pronto y sin libros', async ({ page }) => {
        await simularBusqueda(page);
        const t0 = Date.now();
        await page.goto('/?q=celulas');
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible({ timeout: 5000 });
        expect(Date.now() - t0).toBeLessThan(5000);
        await expect(page.locator('.portada-libro')).toHaveCount(0);
    });
});

test.describe('identidad por tipo', () => {
    test('la hoja cambia de patrón con el tipo y la escena de tinte', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/?q=celulas');
        await expect(hoja(page)).toHaveClass(/hoja-libros/);
        await hoja(page).getByRole('tab', { name: 'Imágenes' }).click();
        await expect(hoja(page)).toHaveClass(/hoja-fotos/);
        await hoja(page).getByRole('tab', { name: 'Videos' }).click();
        await expect(hoja(page)).toHaveClass(/hoja-cine/);
        await hoja(page).getByRole('tab', { name: 'Mentefactos' }).click();
        await expect(hoja(page)).toHaveClass(/hoja-fotos/);
        await expect(page.locator('.portada-escena')).toHaveAttribute('data-tinte', 'metafactos');
    });

    for (const tipo of ['contenido', 'imagenes', 'videos', 'metafactos']) {
        test(`axe sin violaciones serias en la hoja de ${tipo}`, async ({ page }) => {
            await simularBusqueda(page);
            await page.goto(`/?q=celulas&tipo=${tipo}`);
            await expect(hoja(page)).toBeVisible();
            await page.waitForTimeout(1200);
            const r = await new AxeBuilder({ page }).include('[role="region"]').analyze();
            expect(r.violations.filter(v => ['serious', 'critical'].includes(v.impact)).map(v => v.id)).toEqual([]);
        });
    }
});

test.describe('URL, historial y cierre', () => {
    test('las rutas viejas redirigen a la portada con ?q=', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/resultado-busqueda/mitosis/contenido/2');
        await expect(page).toHaveURL(/\/\?q=mitosis&p=2/);
        await page.goto('/resultado-videos/x/videos/1');
        await expect(page).toHaveURL(/tipo=videos/);
    });

    for (const via of ['Esc', 'cerrar', 'logo']) {
        test(`${via} cierra la hoja y deja la URL en /`, async ({ page }) => {
            await simularBusqueda(page);
            await page.goto('/?q=celulas');
            await expect(hoja(page)).toBeVisible();
            if (via === 'Esc') await page.keyboard.press('Escape');
            if (via === 'cerrar') await hoja(page).getByRole('button', { name: 'Cerrar resultados' }).click();
            if (via === 'logo') await page.getByRole('button', { name: 'Volver a la portada' }).click();
            await expect(hoja(page)).toHaveCount(0);
            expect(new URL(page.url()).search).toBe('');
            await expect(page.locator('.portada-escena')).toHaveAttribute('data-reposo', '0');
        });
    }

    test('«atrás» y «adelante» no repiden lo ya buscado', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/');
        await buscar(page, 'células');
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        const n = cuentaBusquedas(sim);
        await page.goBack();
        await expect(hoja(page)).toHaveCount(0);
        await page.goForward();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        expect(cuentaBusquedas(sim)).toBe(n);
    });

    test('abrir un resultado y volver repinta la hoja desde caché sin nuevas peticiones', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/');
        await buscar(page, 'células');
        await hoja(page).getByRole('link', { name: 'Título de contenido 1' }).click();
        await expect(page).toHaveURL(/\/contenido\/c1\/N/);
        const n = cuentaBusquedas(sim);
        await page.goBack();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        expect(cuentaBusquedas(sim)).toBe(n);
    });

    test('a 320 px no hay scroll horizontal con la hoja abierta y se anuncian los resultados', async ({ page }) => {
        await page.setViewportSize({ width: 320, height: 700 });
        await simularBusqueda(page);
        await page.goto('/?q=celulas');
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        expect(await page.evaluate(() => document.documentElement.scrollWidth)).toBeLessThanOrEqual(320);
        await expect(page.locator('[role="status"]')).toContainText('resultados');
    });

    test('«¿Quisiste decir…?» sigue funcionando dentro de la hoja', async ({ page }) => {
        await simularBusqueda(page);
        await page.route('**/api/v1/corregir', route => route.fulfill({
            status: 200, contentType: 'application/json',
            body: JSON.stringify({ texto_corregido: 'suello', cambios: [{ original: 'suello', sugerencias: ['sello', 'suelo'], aplicado: false }] }),
        }));
        await page.goto('/?q=suello');
        await expect(page.locator('#sugerencia-ortografica')).toContainText('¿Quisiste decir sello?');
        await page.locator('#sugerencia-ortografica').getByRole('link').click();
        await expect.poll(() => new URL(page.url()).searchParams.get('q')).toBe('sello');
    });
});

test.describe('menores de la búsqueda', () => {
    test('una URL con tipo inválido o parámetros de más se reemplaza por la canónica', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/?q=celulas&tipo=foo&p=abc&utm=x');
        await expect(hoja(page)).toBeVisible();
        await expect(page).toHaveURL(/\/\?q=celulas$/);
    });

    test('un texto de más de 100 caracteres se recorta (el campo limita y la URL también)', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/?q=' + 'a'.repeat(150));
        await expect(hoja(page)).toBeVisible();
        expect(new URL(page.url()).searchParams.get('q').length).toBe(100);
        expect(await page.getByPlaceholder('Ingresa la palabra clave...').getAttribute('maxlength')).toBe('100');
        expect(sim.peticiones.length).toBeGreaterThan(0);
    });

    test('Esc durante la espera cancela la búsqueda y vuelve a la portada', async ({ page }) => {
        await simularBusqueda(page, { retrasoMs: 1500 });
        await page.goto('/');
        await buscar(page, 'celulas');
        await expect(page.locator('body.portada-buscando')).toBeAttached();
        await page.keyboard.press('Escape');
        await expect(page.locator('body.portada-buscando')).toHaveCount(0);
        expect(new URL(page.url()).search).toBe('');
    });

    test('el logo en la esquina responde a Espacio', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/?q=celulas');
        await expect(hoja(page)).toBeVisible();
        await page.getByRole('button', { name: 'Volver a la portada' }).focus();
        await page.keyboard.press('Space');
        await expect(hoja(page)).toHaveCount(0);
    });

    test('el visor de imagen devuelve el foco al cerrar y atrapa el Tab', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/?q=celulas&tipo=imagenes');
        await expect(hoja(page)).toBeVisible();
        const miniatura = hoja(page).locator('.contenedor_imagenes img').first();
        await miniatura.focus().catch(() => {});
        await miniatura.click();
        const visor = page.getByRole('dialog');
        await expect(visor).toBeVisible();
        for (let i = 0; i < 6; i++) {
            await page.keyboard.press('Tab');
            expect(await visor.evaluate(el => el.contains(document.activeElement))).toBe(true);
        }
        await page.keyboard.press('Escape');
        await expect(visor).toHaveCount(0);
        expect(await page.evaluate(() => document.activeElement && document.activeElement.tagName)).not.toBe('BODY');
    });

    test('un resultado de videos se abre sin recargar la página', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/?q=celulas&tipo=videos');
        await expect(hoja(page)).toBeVisible();
        const enlace = hoja(page).getByRole('link', { name: 'Video 1' });
        await expect(enlace).toBeVisible();
        await page.evaluate(() => { window.__marca = 1; });
        await enlace.click();
        await expect(hoja(page)).toHaveCount(0);
        expect(await page.evaluate(() => window.__marca)).toBe(1);
    });

    test('«Mostrar más» que falla deja un aviso visible y conserva la lista', async ({ page }) => {
        const sim = await simularBusqueda(page, { total: { numero_registros: 30, paginas_consulta: 3 } });
        await page.goto('/?q=celulas&tipo=imagenes');
        await expect(hoja(page)).toBeVisible();
        await expect(hoja(page).locator('.contenedor_imagenes img').first()).toBeVisible(); // la hoja abre al empezar: esperar a la primera página
        sim.estado = 500;
        const mas = hoja(page).getByRole('button', { name: /Mostrar más/ });
        await expect(mas).toBeVisible();
        await mas.click();
        await expect(hoja(page).getByRole('alert')).toBeVisible();
        await expect(hoja(page).locator('.contenedor_imagenes img').first()).toBeVisible();
    });
});

test('las píldoras de tipo y los filtros llevan icono (decorativo, sin cambiar el nombre accesible)', async ({ page }) => {
    await simularBusqueda(page);
    await page.goto('/?q=celulas');
    await expect(hoja(page)).toBeVisible();
    for (const [nombre, icono] of [['Contenido', 'fa-book-open'], ['Imágenes', 'fa-image'], ['Videos', 'fa-video'], ['Mentefactos', 'fa-sitemap']]) {
        const pestana = hoja(page).getByRole('tab', { name: nombre, exact: true });
        await expect(pestana.locator(`i.${icono}[aria-hidden="true"]`)).toHaveCount(1);
    }
    await expect(hoja(page).locator('.filtros-aplicar i.fa-filter[aria-hidden="true"]')).toHaveCount(1);
    await expect(hoja(page).locator('.filtros-busqueda label i[aria-hidden="true"]')).toHaveCount(2);
    // El icono no se come el texto de la píldora
    expect((await hoja(page).getByRole('tab', { name: 'Contenido' }).boundingBox()).width).toBeGreaterThan(90);
});

test('filtros: selectores y botones comparten la misma línea base y altura', async ({ page }) => {
    await simularBusqueda(page);
    await page.goto('/?q=celulas');
    await expect(hoja(page)).toBeVisible();
    await page.waitForTimeout(1200);
    const cajas = await hoja(page).locator('.filtros-busqueda').evaluate(f => [...f.querySelectorAll('select, .filtros-aplicar')].map(e => { const r = e.getBoundingClientRect(); return { y: r.y, b: r.bottom, h: r.height }; }));
    expect(cajas.length).toBeGreaterThanOrEqual(3);
    for (const c of cajas) {
        expect(Math.abs(c.b - cajas[0].b), 'mismo borde inferior').toBeLessThanOrEqual(1);
        expect(Math.abs(c.h - cajas[0].h), 'misma altura').toBeLessThanOrEqual(1);
    }
});

test('al recargar con ?q= el logo y el buscador quedan arriba, visibles y sin tapar por la hoja', async ({ page }) => {
    await simularBusqueda(page);
    for (const recarga of [false, true]) {
        await page.goto('/?q=celulas');
        if (recarga) await page.reload();
        await expect(hoja(page)).toBeVisible();
        await expect(hoja(page).getByText('Título de contenido 1')).toBeVisible();
        await page.waitForTimeout(1200);
        const logo = await page.locator('#img_logo_biblioped').boundingBox();
        const campo = await page.locator('#speechToText').boundingBox();
        const hojaCaja = await hoja(page).boundingBox();
        expect(logo.y, 'logo dentro de la pantalla').toBeGreaterThanOrEqual(0);
        expect(logo.y + logo.height).toBeLessThan(hojaCaja.y);
        expect(campo.y).toBeGreaterThanOrEqual(0);
        expect(campo.y + campo.height, 'el campo queda sobre la hoja').toBeLessThanOrEqual(hojaCaja.y + 2);
    }
});

test.describe('selector de tipo propio', () => {
    const combo = page => page.getByRole('combobox', { name: 'Tipo de búsqueda' });

    test('se abre con un clic, la lista es redonda y elegir «Videos» busca videos', async ({ page }) => {
        const sim = await simularBusqueda(page);
        await page.goto('/');
        await expect(combo(page)).toHaveText(/Buscar Contenido/);
        await combo(page).click();
        const lista = page.getByRole('listbox', { name: 'Tipo de búsqueda' });
        await expect(lista).toBeVisible();
        await expect(lista.getByRole('option')).toHaveCount(4);
        expect(parseFloat(await lista.evaluate(e => getComputedStyle(e).borderRadius))).toBeGreaterThanOrEqual(16);
        expect(await lista.getByRole('option', { name: 'Buscar Contenido' }).evaluate(e => getComputedStyle(e).backgroundColor)).toBe('rgb(10, 127, 114)');
        await lista.getByRole('option', { name: 'Buscar Videos' }).click();
        await expect(lista).toHaveCount(0);
        await expect(combo(page)).toHaveText(/Buscar Videos/);
        await page.getByPlaceholder('Ingresa la palabra clave...').fill('celulas');
        await page.getByRole('button', { name: /^Buscar$/ }).click();
        await expect(page).toHaveURL(/tipo=videos/);
        await expect.poll(() => sim.peticiones.some(p => p.startsWith('busqueda:videos'))).toBe(true);
    });

    test('teclado: Flecha abajo abre y mueve, Intro elige, Esc cierra sin cambiar y devuelve el foco', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/');
        await combo(page).focus();
        await page.keyboard.press('ArrowDown');
        const lista = page.getByRole('listbox', { name: 'Tipo de búsqueda' });
        await expect(lista).toBeVisible();
        await page.keyboard.press('ArrowDown');
        await page.keyboard.press('Enter');
        await expect(combo(page)).toHaveText(/Buscar Imagenes/);
        await expect(lista).toHaveCount(0);
        await expect(combo(page)).toBeFocused();
        await page.keyboard.press('Enter');
        await page.keyboard.press('End');
        await page.keyboard.press('Escape');
        await expect(lista).toHaveCount(0);
        await expect(combo(page)).toHaveText(/Buscar Imagenes/);
        await expect(combo(page)).toBeFocused();
    });

    test('un clic fuera cierra la lista y el selector refleja el tipo de la URL al volver a la portada', async ({ page }) => {
        await simularBusqueda(page);
        await page.goto('/');
        await combo(page).click();
        await page.mouse.click(20, 400);
        await expect(page.getByRole('listbox')).toHaveCount(0);
        await page.goto('/?q=celulas&tipo=videos');
        await expect(hoja(page)).toBeVisible();
        await page.keyboard.press('Escape');
        await expect(hoja(page)).toHaveCount(0);
        await expect(combo(page)).toHaveText(/Buscar Videos/);
    });
});

test('menú «Accesos directos»: filas compactas en píldora, sin hueco arriba y con resalte verde al pasar', async ({ page }) => {
    await page.goto('/');
    await expect(page.locator('#speechToText')).toBeVisible({ timeout: 20000 });
    await page.getByText('Accesos directos').first().click();
    const menu = page.locator('.header-navbar .dropdown-menu:visible').first();
    await expect(menu).toBeVisible();
    const filas = menu.locator('a.btn');
    await expect(filas).toHaveCount(3);
    const caja = await menu.boundingBox();
    const primera = await filas.first().boundingBox();
    expect(primera.y - caja.y, 'sin hueco arriba').toBeLessThanOrEqual(14);
    expect(primera.height).toBeLessThanOrEqual(48);
    expect(await filas.first().evaluate(e => getComputedStyle(e).backgroundColor)).toBe('rgba(0, 0, 0, 0)');
    expect(parseFloat(await filas.first().evaluate(e => getComputedStyle(e).borderRadius))).toBeGreaterThanOrEqual(24);
    await filas.nth(1).hover();
    expect(await filas.nth(1).evaluate(e => getComputedStyle(e).backgroundColor)).toBe('rgb(10, 127, 114)');
    for (const t of ['Diccionario', 'Banco de mentefactos', 'Manual de uso']) await expect(menu.getByText(t)).toBeVisible();
});
