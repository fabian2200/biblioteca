<?php

namespace App\Http\Requests;

class AgregarEstudiantesForoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'ids' => ['required', 'array', 'min:1'],
            'ids.*.id' => ['required', 'regex:/^[0-9a-f]{24}$/i'],
            'ids.*.nombre' => ['required', ...$this->escalar(200)],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['ids.*.id.regex' => 'El campo id de cada estudiante debe ser un identificador válido.'];
    }
}
