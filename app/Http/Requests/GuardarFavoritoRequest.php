<?php

namespace App\Http\Requests;

class GuardarFavoritoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'id' => ['required', 'regex:/^[0-9]{1,12}$/'],
            'titulo' => ['required', ...$this->escalar()],
            'ruta' => ['required', ...$this->escalar()],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['id.regex' => 'El campo id debe ser un número de contenido.'];
    }
}
