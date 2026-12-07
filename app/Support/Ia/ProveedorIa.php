<?php

namespace App\Support\Ia;

use Generator;

/** Modelo de lenguaje detrás del asistente y de la búsqueda semántica. Todo fallo del proveedor es un ErrorDeNegocio(503). */
interface ProveedorIa
{
    /**
     * @param  array<int, array{role: string, content: string}>  $mensajes
     * @param  array<string, mixed>  $opciones
     */
    public function chat(array $mensajes, array $opciones = []): string;

    /**
     * @param  array<int, array{role: string, content: string}>  $mensajes
     * @param  array<string, mixed>  $opciones
     * @return Generator<int, string> trozos de texto
     */
    public function chatEnFlujo(array $mensajes, array $opciones = []): Generator;

    /**
     * @param  array<int, string>  $textos
     * @return array<int, array<int, float>> un vector por texto
     */
    public function embeber(array $textos): array;
}
