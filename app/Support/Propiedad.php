<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Facades\Session;
use MongoDB\BSON\ObjectId;

/**
 * Autorización por objeto: quién puede modificar un recurso. La identidad sale siempre de la sesión.
 */
class Propiedad
{
    public static function esAdministrador(): bool
    {
        return Session::get('tipo_registro') === 'administrador';
    }

    /** El autor del recurso (comparado como texto) o un administrador. */
    public static function esAutorOAdmin(mixed $idAutor): bool
    {
        if (self::esAdministrador()) {
            return true;
        }

        $propio = (string) Session::get('id');

        return $propio !== '' && (string) $idAutor === $propio;
    }

    /** Dueño estricto (sin excepción para administradores): para recursos personales como apuntes. */
    public static function esDueno(mixed $idDueno): bool
    {
        $propio = (string) Session::get('id');

        return $propio !== '' && (string) $idDueno === $propio;
    }

    public static function exigirDueno(mixed $idDueno): void
    {
        if (! self::esDueno($idDueno)) {
            throw new HttpResponseException(response()->json(['mensaje' => 'Sin permiso'], 403));
        }
    }

    /** Lanza 403 si el usuario de la sesión no es el autor ni administrador. */
    public static function exigir(mixed $idAutor): void
    {
        if (! self::esAutorOAdmin($idAutor)) {
            throw new HttpResponseException(response()->json(['mensaje' => 'Sin permiso'], 403));
        }
    }

    /** Convierte un id recibido del cliente en ObjectId; si no es válido responde 422 en vez de fallar con 500. */
    public static function oid(mixed $valor, string $campo = 'id'): ObjectId
    {
        if (! is_string($valor) || ! preg_match('/^[0-9a-f]{24}$/i', $valor)) {
            Entrada::rechazar($campo, "El campo {$campo} no es un identificador válido.");
        }

        return new ObjectId($valor);
    }
}
