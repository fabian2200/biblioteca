<?php

return [
    // Con RESPALDO_PROGRAMADO=true y `php artisan schedule:run` cada minuto, se respalda cada domingo a las 02:00 y se rota.
    'programado' => (bool) env('RESPALDO_PROGRAMADO', false),
];
