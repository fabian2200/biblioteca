<?php

namespace App\Http\Requests;

/** registro-docente, registro-estudiante, editar-docente y editar-estudiante (solo administrador). */
class UsuarioAdminRequest extends SolicitudApi
{
    public function rules(): array
    {
        $edicion = $this->is('api/editar-*');

        $reglas = [
            'nombre' => ['required', ...$this->escalar()],
            'correo' => ['required', 'email', ...$this->escalar()],
            // Al editar, la contraseña vacía significa «conservar la actual».
            'password' => [$edicion ? 'nullable' : 'required', ...$this->escalar()],
        ];

        foreach (['sexo', 'grado', 'grupo', 'jornada', 'imagen', 'direccion', 'identificacion', 'telefono', 'estado', 'tipo_registro'] as $campo) {
            $reglas[$campo] = ['nullable', ...$this->escalar()];
        }

        if ($edicion) {
            $reglas['_id'] = ['required', ...$this->escalar(64)];
        }

        return $reglas;
    }
}
