<?php

namespace App\Http\Requests;

class UsoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['dias' => ['sometimes', 'integer', 'in:7,30,90']];
    }
}
