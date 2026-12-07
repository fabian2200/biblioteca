<?php

namespace App\Http\Requests;

class CambiarPasswordRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'password_old' => ['required', ...$this->escalar()],
            'password_new' => ['required', ...$this->escalar(), function (string $a, mixed $v, \Closure $falla) {
                if (! is_array($v) && mb_strlen((string) $v) < 6) {
                    $falla("El campo {$a} debe tener al menos 6 caracteres.");
                }
            }],
        ];
    }
}
