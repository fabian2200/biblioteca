<?php

namespace App\Http\Requests;

class CrearForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => $this->escalar(64),
            'titulo' => ['required', ...$this->escalar()],
            // La descripción es HTML del editor (Quill): puede ser larga.
            'descripcion' => ['required', ...$this->escalar(200000)],
            'id_contenido' => ['nullable', ...$this->escalar()],
            'tipo_contenido' => ['nullable', ...$this->escalar()],
            'ruta' => ['nullable', ...$this->escalar()],
        ];
    }
}
