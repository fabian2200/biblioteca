<?php

namespace App\Support;

/** ¿Está disponible el canal SSE? Requiere la bandera y un servidor que soporte conexiones largas en paralelo. */
class TiempoReal
{
    public static function sse(): bool
    {
        // `php -S` (cli-server) atiende una petición a la vez: una conexión SSE lo dejaría sin responder a nadie.
        return (bool) config('tiempo_real.sse') && config('tiempo_real.sapi') !== 'cli-server';
    }
}
