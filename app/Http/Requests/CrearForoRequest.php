<?php

namespace App\Http\Requests;

class CrearForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'regex:/^[0-9a-f]{24}$/i'],
            'titulo' => ['required', ...$this->escalar()],
            // La descripción es HTML del editor (Quill): puede ser larga.
            'descripcion' => ['required', ...$this->escalar(200000)],
            'id_contenido' => ['nullable', ...$this->escalar()],
            'tipo_contenido' => ['nullable', ...$this->escalar()],
            'ruta' => ['nullable', ...$this->escalar()],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['ids.*.regex' => 'Cada elemento de ids debe ser un identificador de estudiante válido.'];
    }
}
