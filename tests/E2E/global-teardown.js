// Borra la base efímera de los E2E al terminar (cuentas y datos de prueba no quedan en ninguna base permanente).
// Una base elegida con E2E_BASE no se toca.
const path = require('path');
const { execFileSync } = require('child_process');

module.exports = async () => {
    if (process.env.E2E_BASE) return;
    execFileSync('php', ['artisan', 'e2e:limpiar', '--base=ped_e2e_dev'], { cwd: path.join(__dirname, '..', '..'), stdio: 'ignore' });
};
