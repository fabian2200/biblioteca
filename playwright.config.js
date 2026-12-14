// E2E de la SPA. Levanta `php -S` sobre la base efímera ped_e2e_dev (ver tests/E2E/servidor.php): se crea y siembra al empezar y se borra al terminar.
// Un segundo servidor con PWA=true (puerto +1) solo lo usa pwa.spec.js: el service worker no debe interferir con el resto de pruebas.
// E2E_BASE=ped_xxx_dev elige otra base propia (no se borra al terminar; ver servidor.php).
const { defineConfig } = require('@playwright/test');

const PUERTO = process.env.E2E_PUERTO || '8020';
const PUERTO_PWA = String(Number(PUERTO) + 1);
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
        { name: 'principal', testIgnore: /pwa\.spec\.js/ },
        { name: 'pwa', testMatch: /pwa\.spec\.js/, use: { baseURL: `http://127.0.0.1:${PUERTO_PWA}` } },
    ],
    globalSetup: './tests/E2E/global-setup.js',
    globalTeardown: './tests/E2E/global-teardown.js',
    webServer: [servidor(PUERTO), servidor(PUERTO_PWA, { PWA: 'true' })],
});
