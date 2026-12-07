<?php

namespace App\Support;

use Illuminate\Support\Facades\Session;

/** Lectura y escritura de la sesión del usuario (claves que usa toda la aplicación). */
class SesionActual
{
    /** Abre una sesión nueva (id regenerado: evita la fijación de sesión). */
    public static function abrir(object $usuario): void
    {
        Session::flush();
        Session::start();
        Session::regenerate();
        Session::put('id', $usuario->_id);
        Session::put('nombre', $usuario->nombre ?? null);
        Session::put('correo', $usuario->correo ?? null);
        Session::put('imagen', $usuario->imagen ?? null);
        Session::put('tipo_registro', $usuario->tipo_registro);
        Session::put('logueado', 'ok');
    }

    public static function cerrar(): void
    {
        Session::flush();
    }

    /** Actualiza nombre, correo e imagen tras editar el perfil, sin cerrar la sesión. */
    public static function refrescar(string $nombre, string $correo, mixed $imagen): void
    {
        Session::put('nombre', $nombre);
        Session::put('correo', $correo);
        Session::put('imagen', $imagen);
    }

    public static function datos(): array
    {
        return [
            'id' => Session::get('id'),
            'nombre' => Session::get('nombre'),
            'correo' => Session::get('correo'),
            'imagen' => Session::get('imagen'),
            'tipo_registro' => Session::get('tipo_registro'),
        ];
    }

    public static function actor(): Actor
    {
        return new Actor(self::id(), (string) Session::get('tipo_registro'), (string) Session::get('nombre'));
    }

    public static function id(): string
    {
        return (string) Session::get('id');
    }
}
