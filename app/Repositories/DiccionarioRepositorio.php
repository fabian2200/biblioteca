<?php

namespace App\Repositories;

/** Diccionario y listas de palabras para sugerir correcciones. */
class DiccionarioRepositorio extends Repositorio
{
    protected string $coleccion = 'diccionario';

    /** Entrada del diccionario cuya palabra es exactamente $palabra (sin distinguir mayúsculas). */
    public function entrada(string $palabra): ?object
    {
        return $this->col()->findOne(['palabra' => ['$regex' => '^'.preg_quote($palabra).'$', '$options' => 'i']]);
    }

    /** Palabra con tilde que corresponde a $sinTilde, o null. */
    public function conTilde(string $sinTilde): ?string
    {
        $doc = $this->conexion->coleccion('palabras_tilde')->findOne(['sin_tilde' => ['$regex' => '^'.preg_quote($sinTilde).'$', '$options' => 'i']]);

        return $doc->palabra ?? null;
    }

    /** @return iterable<object> todas las palabras conocidas (cursor) */
    public function palabras(): iterable
    {
        return $this->conexion->coleccion('palabras')->find([], ['projection' => ['palabra' => 1]]);
    }
}
