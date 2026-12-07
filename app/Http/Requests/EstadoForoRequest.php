<?php

namespace App\Http\Requests;

class EstadoForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['estado_actual' => ['required', ...$this->escalar(20)]];
    }
}
