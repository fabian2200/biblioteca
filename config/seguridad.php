<?php

return [
    // Verificación en dos pasos (TOTP) para docentes y administradores. Apagada por defecto: el login no cambia.
    'dos_factores' => (bool) env('AUTH_2FA', false),
    'emisor' => env('APP_NAME', 'BiblioPED'),
];
