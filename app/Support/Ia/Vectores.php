<?php

namespace App\Support\Ia;

use InvalidArgumentException;

/** Vectores de significado: se guardan normalizados (longitud 1) y empaquetados en float32, así el coseno es un producto punto. */
class Vectores
{
    /** @param array<int, float|int> $v */
    public static function empaquetar(array $v): string
    {
        $norma = sqrt(array_sum(array_map(fn ($x) => $x * $x, $v)));
        if ($v === [] || $norma <= 0.0) {
            throw new InvalidArgumentException('El vector está vacío o es nulo.');
        }

        return pack('g*', ...array_map(fn ($x) => $x / $norma, array_values($v)));
    }

    /** @return array<int, float> */
    public static function desempaquetar(string $paquete): array
    {
        return array_values(unpack('g*', $paquete) ?: []);
    }

    /**
     * @param  array<int, float>  $a
     * @param  array<int, float>  $b
     */
    public static function punto(array $a, array $b): float
    {
        $n = count($a);
        if ($n !== count($b)) {
            throw new InvalidArgumentException('Los vectores tienen dimensiones distintas.');
        }

        $suma = 0.0;
        for ($i = 0; $i < $n; $i++) {
            $suma += $a[$i] * $b[$i];
        }

        return $suma;
    }
}
