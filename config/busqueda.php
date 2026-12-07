<?php

return [
    // Búsqueda por relevancia con el índice de texto de MongoDB (ejecutar antes `php artisan mongo:indices`).
    // Apagada, el catálogo responde exactamente como antes.
    'moderna' => (bool) env('BUSQUEDA_MODERNA', false),

    // Corrector integrado (POST /api/v1/corregir). Apagado, el endpoint responde 404 y el cliente usa el servicio externo.
    'corrector' => (bool) env('CORRECTOR_INTERNO', false),

    // Archivo del índice del corrector (lo escribe `php artisan corrector:construir`).
    'corrector_indice' => env('CORRECTOR_INDICE', storage_path('app/corrector/indice.sqlite')),
];
