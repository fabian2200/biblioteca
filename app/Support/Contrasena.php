<?php

namespace App\Support;

use Illuminate\Support\Facades\Hash;

/**
 * Contraseñas de usuario. Convive con las antiguas en texto plano: se aceptan al verificar
 * y se convierten a hash cuando la persona inicia sesión (ver UsuarioController::loginUsuario).
 */
class Contrasena
{
    public static function hacer(string $clave): string
    {
        return Hash::make($clave);
    }

    /** Solo el formato exacto de bcrypt cuenta como hash: una clave antigua que empiece por «$2y$» sigue siendo texto. */
    public static function esHash(mixed $valor): bool
    {
        return is_string($valor) && preg_match('/^\$2y\$\d{2}\$.{53}$/s', $valor) === 1;
    }

    public static function verificar(string $clave, mixed $guardada): bool
    {
        if (! is_string($guardada) || $guardada === '' || $clave === '') {
            return false;
        }

        return self::esHash($guardada) ? Hash::check($clave, $guardada) : hash_equals($guardada, $clave);
    }

    public static function necesitaActualizar(mixed $guardada): bool
    {
        return ! self::esHash($guardada) || Hash::needsRehash($guardada);
    }
}
