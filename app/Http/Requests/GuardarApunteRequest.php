<?php

namespace App\Http\Requests;

class GuardarApunteRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'id_contenido' => ['required', 'regex:/^[0-9]{1,12}$/'],
            'tipo_contenido' => ['required', ...$this->escalar(20)],
            'titulo' => ['required', ...$this->escalar()],
            'data' => ['required', ...$this->escalar(PHP_INT_MAX)],
            'ruta' => ['required', ...$this->escalar()],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['id_contenido.regex' => 'El campo id_contenido debe ser un número de contenido.'];
    }
}
