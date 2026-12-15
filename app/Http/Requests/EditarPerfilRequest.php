<?php

namespace App\Http\Requests;

use App\Support\NombreUsuario;

class EditarPerfilRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'nombre' => ['required', ...$this->escalar()],
            'correo' => ['required', ...$this->escalar(), NombreUsuario::reglaEdicion()],
            'password' => ['nullable', ...$this->escalar()],
            'sexo' => ['nullable', ...$this->escalar()],
            'grado' => ['nullable', ...$this->escalar()],
            'grupo' => ['nullable', ...$this->escalar()],
            'jornada' => ['nullable', ...$this->escalar()],
            'imagen' => ['nullable', ...$this->escalar()],
        ];
    }
}
