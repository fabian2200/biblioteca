<?php

namespace App\Http\Requests;

class CompartirContenidoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'regex:/^[0-9a-f]{24}$/i'],
            'titulo' => ['required', ...$this->escalar()],
            'ruta' => ['required', ...$this->escalar()],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['ids.*.regex' => 'Cada elemento de ids debe ser un identificador de estudiante válido.'];
    }
}
