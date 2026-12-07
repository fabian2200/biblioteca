<?php

namespace App\Http\Requests;

class RegistroEstudianteRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', ...$this->escalar()],
            'correo' => ['required', 'email', ...$this->escalar()],
            'password' => ['required', ...$this->escalar()],
            'sexo' => ['nullable', ...$this->escalar()],
            'grado' => ['nullable', ...$this->escalar()],
            'grupo' => ['nullable', ...$this->escalar()],
            'jornada' => ['nullable', ...$this->escalar()],
            'imagen' => ['nullable', ...$this->escalar()],
        ];
    }
}
