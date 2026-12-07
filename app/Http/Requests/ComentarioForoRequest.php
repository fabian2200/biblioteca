<?php

namespace App\Http\Requests;

/** Respuesta (HTML del editor Quill) a un foro o a un comentario. */
class ComentarioForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['respuesta' => ['required', ...$this->escalar(200000)]];
    }
}
