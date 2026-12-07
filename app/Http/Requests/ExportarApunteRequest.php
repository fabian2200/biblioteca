<?php

namespace App\Http\Requests;

class ExportarApunteRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'id' => ['required', ...$this->escalar(24)],
            'titulo' => ['nullable', ...$this->escalar()],
        ];
    }
}
