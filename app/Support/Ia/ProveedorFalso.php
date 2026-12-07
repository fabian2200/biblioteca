<?php

namespace App\Support\Ia;

use Generator;

/** Proveedor determinista para pruebas y desarrollo sin Ollama. */
class ProveedorFalso implements ProveedorIa
{
    public const DIMENSIONES = 64;

    /** @var array<int, array<int, array{role: string, content: string}>> conversaciones recibidas */
    public array $llamadas = [];

    public int $embeddings = 0;

    /** Llamadas a embeber (lotes). */
    public int $lotes = 0;

    public function __construct(public string $respuesta = '<p>Respuesta de prueba.</p>') {}

    public function chat(array $mensajes, array $opciones = []): string
    {
        $this->llamadas[] = $mensajes;

        return $this->respuesta;
    }

    public function chatEnFlujo(array $mensajes, array $opciones = []): Generator
    {
        $this->llamadas[] = $mensajes;
        foreach (str_split($this->respuesta, 8) as $trozo) {
            yield $trozo;
        }
    }

    /** Bolsa de palabras con hash: textos que comparten palabras (sin tildes ni mayúsculas) quedan cerca. */
    public function embeber(array $textos): array
    {
        $this->embeddings += count($textos);
        $this->lotes++;

        return array_map(function (string $texto) {
            $v = array_fill(0, self::DIMENSIONES, 0.0);
            $limpio = strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
            preg_match_all('/[\p{L}\p{N}]{3,}/u', $limpio, $m);
            foreach ($m[0] as $palabra) {
                $v[crc32($palabra) % self::DIMENSIONES] += 1.0;
            }

            return $v;
        }, array_values($textos));
    }
}
