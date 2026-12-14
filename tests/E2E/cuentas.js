// Cuentas sembradas en la base efímera ped_e2e_dev (la crea tests/E2E/global-setup.js) (ver Tests\Support\MongoPrueba::sembrarUsuarios).
module.exports = {
    estudiante: { correo: 'estudiante@prueba.test', password: 'Clave-Estudiante-1', tipo: 'estudiante' },
    docente: { correo: 'docente@prueba.test', password: 'Clave-Docente-1', tipo: 'docente' },
    administrador: { correo: 'admin@prueba.test', password: 'Clave-Admin-1', tipo: 'administrador' },
};
