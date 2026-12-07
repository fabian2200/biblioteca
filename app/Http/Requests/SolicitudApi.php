<?php

namespace App\Http\Requests;

use Closure;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Base de las validaciones de la API: error uniforme `422 {"mensaje","campo","errores"}`.
 * Las reglas son permisivas a propósito (tipo y longitud): los formularios actuales no deben romperse.
 */
abstract class SolicitudApi extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Valor escalar (texto o número JSON) de hasta $max caracteres. Rechaza arreglos y objetos,
     * que es como llegan los operadores de MongoDB ({"$ne": ""}).
     *
     * @return array<int, Closure>
     */
    protected function escalar(int $max = 255): array
    {
        return [function (string $atributo, mixed $valor, Closure $falla) use ($max) {
            if (is_array($valor) || is_object($valor) || is_bool($valor)) {
                $falla("El campo {$atributo} debe ser texto.");
            } elseif (mb_strlen((string) $valor) > $max) {
                $falla("El campo {$atributo} no puede superar {$max} caracteres.");
            }
        }];
    }

    public function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'email' => 'El campo :attribute debe ser un correo válido.',
            'array' => 'El campo :attribute debe ser una lista.',
            'min' => 'El campo :attribute es demasiado corto.',
            'max' => 'El campo :attribute es demasiado largo.',
            'string' => 'El campo :attribute debe ser texto.',
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        $errores = $validator->errors()->toArray();
        $campo = array_key_first($errores);

        throw new HttpResponseException(response()->json([
            'mensaje' => $errores[$campo][0],
            'campo' => $campo,
            'errores' => $errores,
        ], 422));
    }
}
