const crypto = require('crypto');
const { test, expect } = require('@playwright/test');
const { apiComo, cuentas } = require('./ayudas');

// Verificación en dos pasos en navegador real. Corre contra el servidor con AUTH_2FA=true (ver playwright.config.js).

const ALFABETO = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

/** Código TOTP (RFC 6238: HMAC-SHA1, pasos de 30 s, 6 dígitos) del paso indicado. */
function totp(secretoBase32, paso) {
    let bits = '';
    for (const c of secretoBase32) bits += ALFABETO.indexOf(c).toString(2).padStart(5, '0');
    const clave = Buffer.from(bits.match(/.{8}/g).map(b => parseInt(b, 2)));
    const contador = Buffer.alloc(8);
    contador.writeBigUInt64BE(BigInt(paso));
    const h = crypto.createHmac('sha1', clave).update(contador).digest();
    const o = h[19] & 0x0f;
    const n = ((h[o] & 0x7f) << 24) | (h[o + 1] << 16) | (h[o + 2] << 8) | h[o + 3];
    return String(n % 1000000).padStart(6, '0');
}

test('login de docente con 2FA: pide el código, rechaza uno malo y entra con el correcto', async ({ browser, baseURL }) => {
    test.setTimeout(90000);
    const docente = await apiComo(baseURL, 'docente');
    const ahora = () => Math.floor(Date.now() / 30000);
    let activo = false;
    let secretoActual = null;
    try {
        // Los pasos van en orden creciente porque un código no se reutiliza: confirmar (-1), entrar (0) y desactivar (+1).
        const act = await docente.enviar('POST', '/api/v1/perfil/2fa/activar');
        expect(act.status(), 'AUTH_2FA activo en este servidor').toBe(200);
        const { secreto } = await act.json();
        secretoActual = secreto;
        const base = ahora();
        expect((await docente.enviar('POST', '/api/v1/perfil/2fa/confirmar', { codigo: totp(secreto, base - 1) })).status()).toBe(200);
        activo = true;

        const ctx = await browser.newContext({ baseURL });
        const page = await ctx.newPage();
        await page.goto('/');
        await page.locator('[data-target="#modalLoginForm"]').first().click();
        await page.locator('#miFormulario input[name="correo"]').fill(cuentas.docente.correo);
        await page.locator('#miFormulario input[name="password"]').fill(cuentas.docente.password);

        // 1) sin código: el campo aparece
        const primera = Promise.all([page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'), page.locator('#btnLogin').click()]);
        const [r1] = await primera;
        test.skip(r1.status() === 429, 'límite de intentos de login alcanzado en esta ventana');
        expect(r1.status()).toBe(401);
        const campo = page.locator('#campoCodigo2fa input[name="codigo"]');
        await expect(campo).toBeVisible();

        // 2) código malo: sigue sin sesión
        await campo.fill('000000');
        const [r2] = await Promise.all([page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'), page.locator('#btnLogin').click()]);
        expect(r2.status()).toBe(401);
        expect((await ctx.request.get('/api/v1/sesion')).status()).toBe(200); // sesión sin iniciar (anónima)
        await expect(page.locator('body')).not.toContainText('Usuario docente');

        // 3) código correcto: entra
        await campo.fill(totp(secreto, base));
        const [r3] = await Promise.all([page.waitForResponse(r => r.url().includes('/api/v1/sesion') && r.request().method() === 'POST'), page.locator('#btnLogin').click()]);
        expect(r3.status()).toBe(200);
        await expect(page.locator('body')).toContainText('Usuario docente', { timeout: 15000 });
        await ctx.close();

        // 4) el mismo código no se reutiliza (otro navegador)
        const otro = await browser.newContext({ baseURL });
        const pagina = await otro.newPage();
        await pagina.goto('/');
        const xsrf = decodeURIComponent((await otro.cookies()).find(c => c.name === 'XSRF-TOKEN')?.value || '');
        const reuso = await otro.request.post('/api/v1/sesion', { form: { correo: cuentas.docente.correo, password: cuentas.docente.password, codigo: totp(secreto, base) }, headers: { 'X-XSRF-TOKEN': xsrf, Accept: 'application/json' } });
        expect(reuso.status(), 'un código ya usado no sirve').toBe(401);
        await otro.close();

        // limpieza: se desactiva el 2FA de la cuenta de prueba
        expect((await docente.enviar('POST', '/api/v1/perfil/2fa/desactivar', { codigo: totp(secreto, base + 1) })).status()).toBe(200);
        activo = false;
    } finally {
        if (activo && secretoActual) {
            // Si algo falló a medias, se intenta dejar la cuenta como estaba (los códigos de pasos vecinos valen dentro de la ventana).
            for (const paso of [ahora() + 1, ahora(), ahora() - 1]) {
                if ((await docente.enviar('POST', '/api/v1/perfil/2fa/desactivar', { codigo: totp(secretoActual, paso) })).status() === 200) break;
            }
        }
        await docente.dispose();
    }
});
