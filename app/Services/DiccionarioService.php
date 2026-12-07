<?php

namespace App\Services;

use App\Repositories\DiccionarioRepositorio;
use Illuminate\Support\Str;

/** Definición de una palabra, con sugerencias cuando está mal escrita. */
class DiccionarioService
{
    public function __construct(private DiccionarioRepositorio $diccionario)
    {
    }

    /**
     * @return array{mensaje_opcional: string, significado: string, bandera: bool, imagenes: mixed, sugerencias: array<int, string>}
     */
    public function definir(string $palabra): array
    {
        $entrada = $this->diccionario->entrada($palabra);

        if ($entrada !== null) {
            return $this->respuesta('', $entrada->significado, true, $entrada, []);
        }

        [$similar, $sugerencias] = $this->similar(Str::singular($palabra));
        $entrada = $this->diccionario->entrada($similar);

        if ($entrada !== null) {
            return $this->respuesta('Se muestran resultados de <strong>('.e($similar).')</strong><br>', $entrada->significado, true, $entrada, $sugerencias);
        }

        return $this->respuesta('', 'No se encontraron resultados para la palabra <strong>('.e($similar).')</strong>', false, null, $sugerencias);
    }

    private function respuesta(string $opcional, string $significado, bool $encontrada, ?object $entrada, array $sugerencias): array
    {
        return [
            'mensaje_opcional' => $opcional,
            'significado' => $significado,
            'bandera' => $encontrada,
            'imagenes' => $entrada->imagenes ?? [],
            'sugerencias' => $sugerencias,
        ];
    }

    /**
     * La palabra conocida más parecida (con la tilde que corresponde) y las que están a menos de 2 ediciones.
     *
     * @return array{0: string, 1: array<int, string>}
     */
    private function similar(string $palabra): array
    {
        $palabra = $this->diccionario->conTilde($palabra) ?? $palabra;

        $masSimilar = '';
        $distanciaMinima = PHP_INT_MAX;
        $sugerencias = [];

        foreach ($this->diccionario->palabras() as $doc) {
            $distancia = levenshtein($palabra, $doc->palabra);
            if ($distancia < $distanciaMinima) {
                $distanciaMinima = $distancia;
                $masSimilar = $doc->palabra;
            }
            if ($distancia < 2) {
                $sugerencias[] = $doc->palabra;
            }
        }

        return [$masSimilar !== '' ? $masSimilar : $palabra, $sugerencias];
    }
}
