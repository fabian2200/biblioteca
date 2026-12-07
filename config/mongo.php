<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Conexión a MongoDB
    |--------------------------------------------------------------------------
    |
    | La aplicación guarda su contenido en MongoDB. Las pruebas automáticas
    | fuerzan MONGO_DATABASE=ped_biblioteca_test desde phpunit.xml para no tocar
    | nunca la base real.
    |
    */

    'uri' => env('MONGO_URI', 'mongodb://localhost:27017'),

    'database' => env('MONGO_DATABASE', 'ped_biblioteca'),

];
