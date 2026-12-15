<?php

namespace App\Support;

use Closure;

/**
 * Reglas del nombre de usuario con el que se identifican las cuentas NUEVAS.
 *
 * El campo se sigue llamando `correo` (API, sesión, Mongo y formularios), pero en las altas
 * ya no se acepta un correo: se exige un nombre de usuario. Las cuentas antiguas conservan su
 * correo en ese mismo campo, por eso la edición acepta además un correo válido.
 */
class NombreUsuario
{
    /** De 3 a 30 caracteres; empieza por letra Unicode (tildes, ñ); sin espacios ni «@» (así un correo no pasa). */
    private const PATRON = '/^\p{L}[\p{L}\p{N}._-]{2,29}$/u';

    public const MENSAJE_INVALIDO = 'El usuario debe tener de 3 a 30 caracteres, empezar por una letra y usar solo letras, números, punto, guion o guion bajo. No puede ser un correo.';

    public const MENSAJE_DUPLICADO = 'Ya hay un usuario registrado con ese nombre de usuario.';

    /** ¿Es un nombre de usuario válido (tras recortar espacios)? */
    public static function esValido(mixed $valor): bool
    {
        if (! is_scalar($valor) || is_bool($valor)) {
            return false;
        }

        return preg_match(self::PATRON, trim((string) $valor)) === 1;
    }

    /** ¿Es un correo válido? Solo se admite en ediciones, para cuentas antiguas cuyo identificador es un correo. */
    public static function esCorreo(mixed $valor): bool
    {
        if (! is_scalar($valor) || is_bool($valor)) {
            return false;
        }

        return filter_var(trim((string) $valor), FILTER_VALIDATE_EMAIL) !== false;
    }

    /**
     * Regla de validación para altas: solo nombre de usuario.
     * Los valores no escalares los rechaza ya la regla `escalar()`, aquí se ignoran para no duplicar el error.
     */
    public static function regla(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla) {
            if (is_scalar($valor) && ! is_bool($valor) && ! self::esValido($valor)) {
                $falla(self::MENSAJE_INVALIDO);
            }
        };
    }

    /** Regla para ediciones: nombre de usuario válido O correo válido (cuentas antiguas). */
    public static function reglaEdicion(): Closure
    {
        return function (string $atributo, mixed $valor, Closure $falla) {
            if (is_scalar($valor) && ! is_bool($valor) && ! self::esValido($valor) && ! self::esCorreo($valor)) {
                $falla(self::MENSAJE_INVALIDO);
            }
        };
    }
}
