<?php

/**
 * Router de `php -S` para las pruebas E2E: fuerza la base de DESARROLLO antes de arrancar Laravel
 * (`artisan serve` y `php -S` no heredan MONGO_DATABASE). Nunca debe apuntar a la base real.
 */
$base = 'ped_biblioteca_dev';
// Para revisar a mano con una copia o reproducir el CI con una base vacía (nunca la real): E2E_BASE=ped_biblioteca_copia_test o ped_ci_dev.
// Solo se aceptan nombres ped_*_dev o ped_*_copia_test; cualquier otro se ignora.
$pedida = getenv('E2E_BASE') ?: '';
if ($pedida !== '' && preg_match('/^ped_[a-z0-9_]*(_dev|_copia_test)$/', $pedida)) {
    $base = $pedida;
}
putenv('E2E_SIN_VITE_HOT=1');
$_ENV['E2E_SIN_VITE_HOT'] = $_SERVER['E2E_SIN_VITE_HOT'] = '1';
putenv("MONGO_DATABASE=$base");
$_ENV['MONGO_DATABASE'] = $base;
$_SERVER['MONGO_DATABASE'] = $base;

return require dirname(__DIR__, 2).'/server.php';
