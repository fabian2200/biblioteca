<?php

return [
    // Verificación en dos pasos (TOTP) para docentes y administradores. Apagada por defecto: el login no cambia.
    'dos_factores' => (bool) env('AUTH_2FA', false),
    // Intentos de inicio de sesión por minuto y por correo+IP. Solo las pruebas E2E lo suben (varias pruebas inician sesión seguidas).
    'login_por_minuto' => (int) env('LOGIN_POR_MINUTO', 5),
    'emisor' => env('APP_NAME', 'BiblioPED'),
];
