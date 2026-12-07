<?php

namespace App\Http\Requests;

/** `infoColegio` llega como texto JSON (formulario multipart) con nombre, sede, municipio y departamento. */
class EditarColegioRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'infoColegio' => ['required', 'string', function (string $atributo, mixed $valor, \Closure $falla) {
                $info = json_decode($valor, true);
                if (! is_array($info)) {
                    $falla('El campo infoColegio debe ser un JSON válido.');

                    return;
                }
                foreach (['nombre', 'sede', 'municipio', 'departamento'] as $campo) {
                    if (! isset($info[$campo]) || ! is_string($info[$campo]) || mb_strlen($info[$campo]) > 200) {
                        $falla("El campo {$campo} de infoColegio es obligatorio y debe ser texto de hasta 200 caracteres.");

                        return;
                    }
                }
            }],
        ];
    }

    /** @return array{nombre: string, sede: string, municipio: string, departamento: string} */
    public function info(): array
    {
        return json_decode((string) $this->input('infoColegio'), true);
    }
}
