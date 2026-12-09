<?php

return [
    // GET /api/v1/eventos (SSE). Apagado responde 404 y el cliente usa solo el sondeo adaptativo.
    // Cada conexión ocupa un proceso de PHP: úsalo con PHP-FPM o Apache (con `php -S` se desactiva solo).
    'sse' => (bool) env('TIEMPO_REAL_SSE', false),
    // Con `php -S` (cli-server) el canal se desactiva solo aunque la bandera esté encendida (ver App\Support\TiempoReal).
    'sapi' => PHP_SAPI,
    // Segundos que dura cada conexión; el navegador se reconecta solo (`retry`).
    'ventana' => (int) env('TIEMPO_REAL_VENTANA', 25),
    // Conexiones SSE simultáneas permitidas; la siguiente recibe 503 con Retry-After.
    'max' => (int) env('TIEMPO_REAL_MAX', 50),
    // Cada cuántos segundos revisa si hay novedades dentro de una conexión.
    'revision' => (int) env('TIEMPO_REAL_REVISION', 2),
];
