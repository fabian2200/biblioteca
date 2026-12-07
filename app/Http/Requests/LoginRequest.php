<?php

namespace App\Http\Requests;

class LoginRequest extends SolicitudApi
{
    public function rules(): array
    {
        // Vacío o ausente sigue siendo un «usuario y/o contraseña incorrecta» normal; solo el tipo se valida.
        return ['correo' => ['nullable', ...$this->escalar()], 'password' => ['nullable', ...$this->escalar()], 'codigo' => ['nullable', ...$this->escalar(10)]];
    }
}
