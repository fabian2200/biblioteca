<?php

/**
 * Router de `php -S` para las pruebas E2E: fuerza la base EFÍMERA de los E2E antes de arrancar Laravel
 * (`artisan serve` y `php -S` no heredan MONGO_DATABASE). global-setup.js la crea y siembra; global-teardown.js la borra.
 * Nunca debe apuntar a la base real.
 */
$base = 'ped_e2e_dev';
// Para otra base propia (nunca la real): E2E_BASE=ped_xxx_dev. Solo se aceptan nombres ped_*_dev distintos de ped_biblioteca_dev.
$pedida = getenv('E2E_BASE') ?: '';
if ($pedida !== '' && $pedida !== 'ped_biblioteca_dev' && preg_match('/^ped_[a-z0-9_]*_dev$/', $pedida)) {
    $base = $pedida;
}
putenv('E2E_SIN_VITE_HOT=1');
$_ENV['E2E_SIN_VITE_HOT'] = $_SERVER['E2E_SIN_VITE_HOT'] = '1';
putenv("MONGO_DATABASE=$base");
$_ENV['MONGO_DATABASE'] = $base;
$_SERVER['MONGO_DATABASE'] = $base;

return require dirname(__DIR__, 2).'/server.php';
