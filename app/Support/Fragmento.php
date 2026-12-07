<?php

namespace App\Support;

/**
 * Fragmento de un texto largo alrededor de lo buscado, listo para `v-html`: todo el texto sale escapado y la única
 * etiqueta que se añade es <mark> (nunca se interpreta HTML del contenido).
 */
final class Fragmento
{
    private const SIN_TILDE = ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u', 'ñ' => 'n'];

    public static function de(string $texto, string $consulta, int $largo = 240): string
    {
        $texto = trim((string) preg_replace('/\s+/u', ' ', $texto));
        if ($texto === '') {
            return '';
        }

        $patron = self::patron($consulta);
        $normal = self::normalizar($texto);

        $inicio = 0;
        if ($patron !== null && preg_match($patron, $normal, $m, PREG_OFFSET_CAPTURE)) {
            $inicio = max(0, self::caracteres($normal, $m[0][1]) - intdiv($largo, 3));
        }

        [$ventana, $desde, $hasta] = self::ventana($texto, $inicio, $largo);
        $salida = $patron === null ? self::e($ventana) : self::resaltar($ventana, $patron);

        return ($desde > 0 ? '…' : '').$salida.($hasta < mb_strlen($texto) ? '…' : '');
    }

    /** Sin tildes ni mayúsculas, con la misma cantidad de caracteres que el original (para alinear posiciones). */
    private static function normalizar(string $texto): string
    {
        return strtr(mb_strtolower($texto), self::SIN_TILDE);
    }

    /** Patrón que reconoce las palabras que empiezan por cada término (así `planta` también marca «plantas»). */
    private static function patron(string $consulta): ?string
    {
        $raices = [];
        foreach (preg_split('/[^\p{L}\p{N}]+/u', self::normalizar($consulta), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $t) {
            if (mb_strlen($t) >= 3) {
                $raices[] = preg_quote(mb_strlen($t) > 5 ? mb_substr($t, 0, -2) : $t, '/');
            }
        }

        return $raices === [] ? null : '/(?<![\p{L}\p{N}])(?:'.implode('|', array_unique($raices)).')[\p{L}\p{N}]*/u';
    }

    private static function caracteres(string $texto, int $bytes): int
    {
        return mb_strlen(substr($texto, 0, $bytes));
    }

    /** @return array{0: string, 1: int, 2: int} ventana de ~$largo caracteres sin cortar palabras, y sus límites */
    private static function ventana(string $texto, int $inicio, int $largo): array
    {
        $total = mb_strlen($texto);
        $desde = $inicio;
        if ($desde > 0) { // retrocede hasta el comienzo de una palabra
            while ($desde > 0 && mb_substr($texto, $desde - 1, 1) !== ' ') {
                $desde--;
            }
        }

        $hasta = min($total, $desde + $largo);
        if ($hasta < $total) { // retrocede hasta el final de una palabra
            while ($hasta > $desde && mb_substr($texto, $hasta, 1) !== ' ') {
                $hasta--;
            }
            if ($hasta === $desde) {
                $hasta = min($total, $desde + $largo);
            }
        }

        return [mb_substr($texto, $desde, $hasta - $desde), $desde, $hasta];
    }

    private static function resaltar(string $ventana, string $patron): string
    {
        $normal = self::normalizar($ventana);
        if (! preg_match_all($patron, $normal, $coincidencias, PREG_OFFSET_CAPTURE)) {
            return self::e($ventana);
        }

        $salida = '';
        $cursor = 0;
        foreach ($coincidencias[0] as [$palabra, $bytes]) {
            $ini = self::caracteres($normal, $bytes);
            $fin = $ini + mb_strlen($palabra);
            $salida .= self::e(mb_substr($ventana, $cursor, $ini - $cursor)).'<mark>'.self::e(mb_substr($ventana, $ini, $fin - $ini)).'</mark>';
            $cursor = $fin;
        }

        return $salida.self::e(mb_substr($ventana, $cursor));
    }

    private static function e(string $texto): string
    {
        return htmlspecialchars($texto, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
