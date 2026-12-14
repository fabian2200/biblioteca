// Prepara la base efímera de los E2E (ped_e2e_dev: se limpia, se siembra con las 3 cuentas y se indexa) y guarda las sesiones.
// Salvaguarda: las cuentas de prueba solo existen ahí. Si el login falla, el servidor no usa esa base y se aborta
// (nunca se escribe en la base real).
// Inicia sesión una vez por perfil y guarda las cookies (el login tiene límite de 5 intentos por minuto).
const fs = require('fs');
const path = require('path');
const { execFileSync } = require('child_process');
const { request } = require('@playwright/test');
const cuentas = require('./cuentas');

const DIRECTORIO = path.join(__dirname, '.sesiones');

const artisan = (...args) => execFileSync('php', ['artisan', ...args], { cwd: path.join(__dirname, '..', '..'), stdio: 'ignore' });

module.exports = async config => {
    const baseURL = config.projects[0].use.baseURL;
    const propia = process.env.E2E_BASE; // base elegida por el usuario: no se limpia
    const base = propia || 'ped_e2e_dev';
    if (!propia) artisan('e2e:limpiar', `--base=${base}`);
    artisan('e2e:sembrar', `--base=${base}`);
    artisan('mongo:indices', `--base=${base}`);
    fs.mkdirSync(DIRECTORIO, { recursive: true });

    for (const perfil of ['administrador', 'docente', 'estudiante']) {
        const ctx = await request.newContext({ baseURL });
        await ctx.get('/');
        const estado = await ctx.storageState();
        const xsrf = decodeURIComponent((estado.cookies.find(c => c.name === 'XSRF-TOKEN') || {}).value || '');
        const r = await ctx.post('/api/v1/sesion', {
            data: { correo: cuentas[perfil].correo, password: cuentas[perfil].password },
            headers: { 'X-XSRF-TOKEN': xsrf, Accept: 'application/json' },
        });
        if (r.status() === 429 && fs.existsSync(path.join(DIRECTORIO, `${perfil}.json`))) {
            await ctx.dispose();
            continue; // límite de logins: se reutiliza la sesión guardada
        }
        if (r.status() !== 200) {
            throw new Error(`El servidor E2E no usa la base de pruebas (login de ${perfil} rechazado: ${r.status()}). Se aborta.`);
        }
        fs.writeFileSync(path.join(DIRECTORIO, `${perfil}.json`), JSON.stringify(await ctx.storageState()));
        await ctx.dispose();
    }
};
