<?php

namespace App\Http\Requests;

class EditarComentarioForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['comentarioTexto' => ['required', ...$this->escalar(200000)]];
    }
}
