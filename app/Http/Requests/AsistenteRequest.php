<?php

namespace App\Http\Requests;

class AsistenteRequest extends SolicitudApi
{
    public const MAX_MENSAJE = 1000;

    public const MAX_TURNOS = 10;

    public const MAX_TURNO = 4000;

    public function rules(): array
    {
        return [
            'tipo' => ['required', 'in:N,T'],
            'id' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'mensaje' => ['required', ...$this->escalar(self::MAX_MENSAJE)],
            'historial' => ['sometimes', 'array', 'max:'.self::MAX_TURNOS],
            'historial.*.role' => ['required', 'in:user,assistant'],
            'historial.*.content' => ['required', ...$this->escalar(self::MAX_TURNO)],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + ['historial.max' => 'El historial admite hasta '.self::MAX_TURNOS.' mensajes.', 'in' => 'El campo :attribute no es válido.', 'integer' => 'El campo :attribute debe ser un número.'];
    }
}
