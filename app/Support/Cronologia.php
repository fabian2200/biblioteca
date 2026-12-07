<?php

namespace App\Support;

/** Orden por fecha para documentos con `fecha` (d/m/Y) y `horas` (H:i:s), como los guardan foros y recomendaciones. */
class Cronologia
{
    /**
     * @param  array<int, mixed>  $lista  arreglos o documentos BSON
     * @return array<int, mixed>
     */
    public static function masRecientesPrimero(array $lista): array
    {
        $zona = new \DateTimeZone('America/Bogota');
        $marca = function (mixed $x) use ($zona): int {
            $f = \DateTime::createFromFormat('d/m/Y H:i:s', ($x['fecha'] ?? '').' '.($x['horas'] ?? ''), $zona);

            return $f ? $f->getTimestamp() : 0;
        };
        usort($lista, fn ($a, $b) => $marca($b) <=> $marca($a));

        return $lista;
    }
}
