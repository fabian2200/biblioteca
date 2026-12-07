<?php

namespace App\Support\Corrector;

/**
 * Corrector ortográfico determinista para consultas cortas del catálogo escolar.
 *
 * Solo toca palabras que no están en el índice; reemplaza únicamente cuando hay un candidato claramente mejor
 * (a distancia 1, o a distancia 2 si es una palabra del catálogo). En caso de empate deja el texto como estaba
 * y devuelve las sugerencias, para que la interfaz pregunte «¿quisiste decir…?».
 */
class Corrector
{
    public const MAX_CARACTERES = 200;

    public const MAX_PALABRAS = 12;

    private const MAX_SUGERENCIAS = 5;

    public function __construct(private IndiceCorrector $indice) {}

    /** Cantidad de palabras (para validar el tope antes de corregir). */
    public static function contarPalabras(string $texto): int
    {
        return (int) preg_match_all('/[\p{L}\p{N}]+/u', $texto);
    }

    /**
     * @return array{texto_corregido: string, cambios: array<int, array{original: string, sugerencias: array<int, string>, aplicado: bool}>}
     */
    public function corregir(string $texto): array
    {
        // Alterna palabra y separador (espacios y puntuación se conservan tal cual).
        $partes = preg_split('/([^\p{L}\p{N}]+)/u', $texto, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$texto];
        $cambios = [];
        $inicioDeFrase = true;

        foreach ($partes as $i => $parte) {
            if ($parte === '') {
                continue;
            }
            if ($i % 2 === 1) { // separador
                $inicioDeFrase = $inicioDeFrase || (bool) preg_match('/[.!?¿¡\n]/u', $parte);

                continue;
            }

            $revision = $this->revisar($parte, $inicioDeFrase);
            $inicioDeFrase = false;
            if ($revision === null) {
                continue;
            }
            $cambios[] = $revision['cambio'];
            if ($revision['cambio']['aplicado']) {
                $partes[$i] = $revision['reemplazo'];
            }
        }

        return ['texto_corregido' => implode('', $partes), 'cambios' => $cambios];
    }

    /** @return array{cambio: array{original: string, sugerencias: array<int, string>, aplicado: bool}, reemplazo: string}|null */
    private function revisar(string $palabra, bool $inicioDeFrase): ?array
    {
        if (mb_strlen($palabra) < IndiceCorrector::LARGO_MINIMO || preg_match('/\d/u', $palabra)) {
            return null;
        }

        $mayuscula = mb_strtoupper(mb_substr($palabra, 0, 1)) === mb_substr($palabra, 0, 1);
        $otrasMayusculas = mb_substr($palabra, 1) !== mb_strtolower(mb_substr($palabra, 1));
        if ($otrasMayusculas || ($mayuscula && ! $inicioDeFrase)) {
            return null; // siglas y nombres propios
        }

        $norm = IndiceCorrector::normalizar($palabra);
        if ($this->indice->conoce($norm)) {
            return null;
        }

        $limite = mb_strlen($norm) <= 5 ? 1 : 2;
        $candidatos = [];
        foreach ($this->indice->candidatos($norm) as $c) {
            $d = $this->distancia($norm, $c['norm'], $limite);
            if ($d !== null) {
                $candidatos[] = $c + ['distancia' => $d];
            }
        }
        if ($candidatos === []) {
            return null;
        }

        usort($candidatos, fn (array $a, array $b) => [$a['distancia'], $b['frecuencia'], $a['forma']] <=> [$b['distancia'], $a['frecuencia'], $b['forma']]);

        $mejor = $candidatos[0];
        $segundo = $candidatos[1] ?? null;
        $claro = $segundo === null || $segundo['distancia'] > $mejor['distancia'] || $mejor['frecuencia'] >= 3 * $segundo['frecuencia'];
        $aplicado = $claro && ($mejor['distancia'] === 1 || $mejor['frecuencia'] >= 2);

        $conMayuscula = fn (string $forma) => $mayuscula ? mb_strtoupper(mb_substr($forma, 0, 1)).mb_substr($forma, 1) : $forma;

        return [
            'cambio' => [
                'original' => $palabra,
                'sugerencias' => array_map(fn (array $c) => $conMayuscula($c['forma']), array_slice($candidatos, 0, self::MAX_SUGERENCIAS)),
                'aplicado' => $aplicado,
            ],
            'reemplazo' => $conMayuscula($mejor['forma']),
        ];
    }

    /** Distancia de Damerau-Levenshtein (con transposición de vecinas); null si supera $limite. */
    private function distancia(string $a, string $b, int $limite): ?int
    {
        $x = mb_str_split($a);
        $y = mb_str_split($b);
        $n = count($x);
        $m = count($y);
        if (abs($n - $m) > $limite) {
            return null;
        }

        $d = [];
        for ($i = 0; $i <= $n; $i++) {
            $d[$i][0] = $i;
        }
        for ($j = 0; $j <= $m; $j++) {
            $d[0][$j] = $j;
        }
        for ($i = 1; $i <= $n; $i++) {
            for ($j = 1; $j <= $m; $j++) {
                $costo = $x[$i - 1] === $y[$j - 1] ? 0 : 1;
                $d[$i][$j] = min($d[$i - 1][$j] + 1, $d[$i][$j - 1] + 1, $d[$i - 1][$j - 1] + $costo);
                if ($i > 1 && $j > 1 && $x[$i - 1] === $y[$j - 2] && $x[$i - 2] === $y[$j - 1]) {
                    $d[$i][$j] = min($d[$i][$j], $d[$i - 2][$j - 2] + 1);
                }
            }
        }

        return $d[$n][$m] <= $limite ? $d[$n][$m] : null;
    }
}
