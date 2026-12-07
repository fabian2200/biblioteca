// Salvaguarda + sesiones: las cuentas de prueba solo existen en ped_biblioteca_dev. Si el login del
// administrador falla, el servidor no usa esa base y se aborta (nunca se escribe en la base real).
// Inicia sesión una vez por perfil y guarda las cookies (el login tiene límite de 5 intentos por minuto).
const fs = require('fs');
const path = require('path');
const { request } = require('@playwright/test');
const cuentas = require('./cuentas');

const DIRECTORIO = path.join(__dirname, '.sesiones');

module.exports = async config => {
    const baseURL = config.projects[0].use.baseURL;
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
            throw new Error(`El servidor E2E no usa ped_biblioteca_dev (login de ${perfil} rechazado: ${r.status()}). Se aborta.`);
        }
        fs.writeFileSync(path.join(DIRECTORIO, `${perfil}.json`), JSON.stringify(await ctx.storageState()));
        await ctx.dispose();
    }
};
