<?php

/**
 * Router de `php -S` para las pruebas E2E: fuerza la base de DESARROLLO antes de arrancar Laravel
 * (`artisan serve` y `php -S` no heredan MONGO_DATABASE). Nunca debe apuntar a la base real.
 */
$base = 'ped_biblioteca_dev';
// Para revisar a mano con una copia (nunca la real): E2E_BASE=ped_biblioteca_copia_test. Cualquier otro nombre se ignora.
$pedida = getenv('E2E_BASE') ?: '';
if ($pedida !== '' && (str_ends_with($pedida, '_copia_test') || $pedida === 'ped_biblioteca_dev')) {
    $base = $pedida;
}
putenv('E2E_SIN_VITE_HOT=1');
$_ENV['E2E_SIN_VITE_HOT'] = $_SERVER['E2E_SIN_VITE_HOT'] = '1';
putenv("MONGO_DATABASE=$base");
$_ENV['MONGO_DATABASE'] = $base;
$_SERVER['MONGO_DATABASE'] = $base;

return require dirname(__DIR__, 2).'/server.php';
