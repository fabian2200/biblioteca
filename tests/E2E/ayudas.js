const fs = require('fs');
const { request } = require('@playwright/test');
const path = require('path');
const cuentas = require('./cuentas');

// Con CORRECTOR_INTERNO=false /api/v1/corregir responde 404 a propósito (el cliente cae al servicio externo): no es un fallo.
const ESPERADOS = [/^404 .*\/api\/v1\/corregir$/];

/** Registra respuestas 4xx/5xx y errores de página para afirmar que no hay ninguno inesperado. */
function vigilar(page, permitidos = []) {
    const fallos = [];
    page.on('response', r => {
        const url = r.url();
        if (r.status() >= 400 && ![...ESPERADOS, ...permitidos].some(p => p.test(`${r.status()} ${url}`))) {
            fallos.push(`${r.status()} ${url}`);
        }
    });
    page.on('pageerror', e => fallos.push('pageerror: ' + e.message));
    return fallos;
}

/** Entra como el perfil usando las cookies que guardó global-setup (evita el límite de logins). */
async function entrar(page, perfil) {
    const estado = JSON.parse(fs.readFileSync(path.join(__dirname, '.sesiones', `${perfil}.json`), 'utf8'));
    await page.context().addCookies(estado.cookies);
    await page.goto('/');
}

/** Contexto de API con la sesión guardada del perfil; `enviar(metodo, url, data)` añade el token CSRF. */
async function apiComo(baseURL, perfil) {
    const ctx = await request.newContext({ baseURL, storageState: path.join(__dirname, '.sesiones', `${perfil}.json`) });
    await ctx.get('/api/v1/sesion');
    const xsrf = async () => decodeURIComponent(((await ctx.storageState()).cookies.find(c => c.name === 'XSRF-TOKEN') || {}).value || '');
    ctx.xsrf = xsrf;
    ctx.enviar = async (metodo, url, data) => ctx.fetch(url, { method: metodo, data, headers: { 'X-XSRF-TOKEN': await xsrf(), Accept: 'application/json' } });
    return ctx;
}

module.exports = { vigilar, entrar, apiComo, cuentas };
