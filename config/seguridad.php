<?php

return [
    // Intentos de inicio de sesión por minuto y por correo+IP. Solo las pruebas E2E lo suben (varias pruebas inician sesión seguidas).
    'login_por_minuto' => (int) env('LOGIN_POR_MINUTO', 5),
];
