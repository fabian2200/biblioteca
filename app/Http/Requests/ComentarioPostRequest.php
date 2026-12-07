<?php

namespace App\Http\Requests;

/** Comentario o respuesta en la comunidad (texto plano). */
class ComentarioPostRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['comentarioTexto' => ['required', ...$this->escalar(5000)]];
    }
}
