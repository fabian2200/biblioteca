<?php

namespace App\Http\Requests;

/** guardar-respuesta (id_foro) y guardar-respuesta-comentario (id_comentario). */
class RespuestaRequest extends SolicitudApi
{
    public function rules(): array
    {
        $destino = $this->is('api/guardar-respuesta-comentario') ? 'id_comentario' : 'id_foro';

        return [
            $destino => ['required', ...$this->escalar(64)],
            // HTML del editor (Quill).
            'respuesta' => ['required', ...$this->escalar(200000)],
        ];
    }
}
