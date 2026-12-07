<?php

namespace App\Http\Requests;

class CodigoDosFactoresRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['codigo' => ['required', ...$this->escalar(10)]];
    }
}
