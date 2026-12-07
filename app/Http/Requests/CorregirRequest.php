<?php

namespace App\Http\Requests;

use App\Support\Corrector\Corrector;

class CorregirRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['texto' => ['required', ...$this->escalar(Corrector::MAX_CARACTERES), function (string $atributo, mixed $valor, \Closure $falla) {
            if (is_string($valor) && Corrector::contarPalabras($valor) > Corrector::MAX_PALABRAS) {
                $falla('El campo texto admite hasta '.Corrector::MAX_PALABRAS.' palabras.');
            }
        }]];
    }
}
