// E2E de la SPA. Levanta `php -S` sobre la base ped_biblioteca_dev (ver tests/E2E/servidor.php).
// Un segundo servidor con PWA=true (puerto +1) solo lo usa pwa.spec.js: el service worker no debe interferir con el resto de pruebas.
// Un tercero con AUTH_2FA=true (puerto +2) solo lo usa dosfactores.spec.js. E2E_BASE=ped_xxx_dev elige otra base (ver servidor.php).
const { defineConfig } = require('@playwright/test');

const PUERTO = process.env.E2E_PUERTO || '8020';
const PUERTO_PWA = String(Number(PUERTO) + 1);
const PUERTO_2FA = String(Number(PUERTO) + 2);
const servidor = (puerto, env = {}) => ({
    command: `php -S 127.0.0.1:${puerto} -t public tests/E2E/servidor.php`,
    url: `http://127.0.0.1:${puerto}/api/v1/salud`,
    reuseExistingServer: false,
    stdout: 'ignore',
    stderr: 'ignore',
    timeout: 30000,
    env: { LOGIN_POR_MINUTO: '1000', ...env },
});

module.exports = defineConfig({
    testDir: 'tests/E2E',
    testMatch: /.*\.spec\.js/,
    timeout: 60000,
    workers: 1,
    reporter: process.env.CI ? [['list'], ['github']] : [['list']],
    use: { baseURL: `http://127.0.0.1:${PUERTO}`, viewport: { width: 1366, height: 800 }, locale: 'es-CO', channel: process.env.E2E_CANAL || 'chrome' },
    projects: [
        { name: 'principal', testIgnore: /(pwa|dosfactores)\.spec\.js/ },
        { name: 'pwa', testMatch: /pwa\.spec\.js/, use: { baseURL: `http://127.0.0.1:${PUERTO_PWA}` } },
        { name: 'dos-factores', testMatch: /dosfactores\.spec\.js/, use: { baseURL: `http://127.0.0.1:${PUERTO_2FA}` } },
    ],
    globalSetup: './tests/E2E/global-setup.js',
    webServer: [servidor(PUERTO, { TEMA_OSCURO: 'true' }), servidor(PUERTO_PWA, { PWA: 'true' }), servidor(PUERTO_2FA, { AUTH_2FA: 'true' })],
});
