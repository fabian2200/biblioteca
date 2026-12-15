<?php

namespace App\Http\Requests;

use App\Support\NombreUsuario;

/** Alta (POST) y edición (PUT) de docentes y estudiantes (solo administrador). */
class UsuarioAdminRequest extends SolicitudApi
{
    public function rules(): array
    {
        $edicion = $this->isMethod('PUT');

        $reglas = [
            'nombre' => ['required', ...$this->escalar()],
            'correo' => ['required', ...$this->escalar(), $edicion ? NombreUsuario::reglaEdicion() : NombreUsuario::regla()],
            // Al editar, la contraseña vacía significa «conservar la actual».
            'password' => [$edicion ? 'nullable' : 'required', ...$this->escalar()],
        ];

        foreach (['sexo', 'grado', 'grupo', 'jornada', 'imagen', 'direccion', 'identificacion', 'telefono', 'estado'] as $campo) {
            $reglas[$campo] = ['nullable', ...$this->escalar()];
        }

        return $reglas;
    }
}
