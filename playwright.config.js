// E2E de la SPA. Levanta `php -S` sobre la base ped_biblioteca_dev (ver tests/E2E/servidor.php).
const { defineConfig } = require('@playwright/test');

const PUERTO = process.env.E2E_PUERTO || '8020';

module.exports = defineConfig({
    testDir: 'tests/E2E',
    testMatch: /.*\.spec\.js/,
    timeout: 60000,
    workers: 1,
    reporter: [['list']],
    use: { baseURL: `http://127.0.0.1:${PUERTO}`, viewport: { width: 1366, height: 800 }, locale: 'es-CO', channel: process.env.E2E_CANAL || 'chrome' },
    globalSetup: './tests/E2E/global-setup.js',
    webServer: {
        command: `php -S 127.0.0.1:${PUERTO} -t public tests/E2E/servidor.php`,
        url: `http://127.0.0.1:${PUERTO}/api/v1/salud`,
        reuseExistingServer: false,
        stdout: 'ignore',
        stderr: 'ignore',
        timeout: 30000,
    },
});
