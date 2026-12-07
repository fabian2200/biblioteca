<?php

/**
 * Router de `php -S` para las pruebas E2E: fuerza la base de DESARROLLO antes de arrancar Laravel
 * (`artisan serve` y `php -S` no heredan MONGO_DATABASE). Nunca debe apuntar a la base real.
 */
$base = 'ped_biblioteca_dev';
putenv("MONGO_DATABASE=$base");
$_ENV['MONGO_DATABASE'] = $base;
$_SERVER['MONGO_DATABASE'] = $base;

return require dirname(__DIR__, 2).'/server.php';
