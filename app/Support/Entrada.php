<?php

namespace App\Support;

use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;

/**
 * Lectura validada de parámetros de entrada y escape de patrones de búsqueda.
 * Toda entrada inválida termina en un 422 JSON {"mensaje", "campo"}, nunca en un 500.
 */
class Entrada
{
    /** Texto recortado ('' si falta); rechaza lo que no sea string o exceda $max caracteres. */
    public static function texto(Request $request, string $clave, int $max = 100): string
    {
        $valor = $request->input($clave);

        if ($valor === null) {
            return '';
        }

        if (! is_string($valor)) {
            self::rechazar($clave, "El campo {$clave} debe ser texto.");
        }

        if (! mb_check_encoding($valor, 'UTF-8')) {
            self::rechazar($clave, "El campo {$clave} no es UTF-8 válido.");
        }

        $valor = trim($valor);

        if (mb_strlen($valor) > $max) {
            self::rechazar($clave, "El campo {$clave} no puede superar {$max} caracteres.");
        }

        return $valor;
    }

    /** Número de página (entero >= 1); 1 si falta o está vacío. */
    public static function pagina(Request $request, string $clave = 'pagina'): int
    {
        $valor = $request->input($clave);

        if ($valor === null || $valor === '') {
            return 1;
        }

        if ((! is_string($valor) && ! is_int($valor)) || ! preg_match('/^[1-9][0-9]*$/', (string) $valor)) {
            self::rechazar($clave, "El campo {$clave} debe ser un entero mayor o igual a 1.");
        }

        return (int) $valor;
    }

    /** Filtro opcional (asignatura, grado…): 'no' si falta o está vacío; string de hasta 50 caracteres. */
    public static function filtro(Request $request, string $clave): string
    {
        $valor = $request->input($clave);

        if ($valor === null || $valor === '') {
            return 'no';
        }

        if (! is_string($valor) || ! mb_check_encoding($valor, 'UTF-8') || mb_strlen($valor) > 50) {
            self::rechazar($clave, "El campo {$clave} debe ser texto de hasta 50 caracteres.");
        }

        return trim($valor);
    }

    /** Escapa los metacaracteres para usar el texto como literal dentro de un $regex de MongoDB. */
    public static function patron(string $texto): string
    {
        return preg_quote($texto);
    }

    public static function rechazar(string $campo, string $mensaje): never
    {
        throw new HttpResponseException(response()->json(['mensaje' => $mensaje, 'campo' => $campo], 422));
    }
}
