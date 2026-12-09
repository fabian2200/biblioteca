<?php

return [
    // N6: con false cada tarea se ejecuta en línea (comportamiento previo); con true se encola y la procesa `tareas:procesar`.
    'segundo_plano' => (bool) env('TAREAS_SEGUNDO_PLANO', false),

    // Intentos antes de dar una tarea por fallida.
    'intentos' => (int) env('TAREAS_INTENTOS', 3),

    // Segundos tras los que una tarea «en proceso» se considera abandonada y vuelve a la cola.
    'caducidad' => (int) env('TAREAS_CADUCIDAD', 300),

    // Días que se conservan las tareas completadas y los PDF generados.
    'retencion_dias' => (int) env('TAREAS_RETENCION_DIAS', 7),
];
