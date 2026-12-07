<?php

namespace App\Http\Requests;

use Illuminate\Validation\Rule;

/** Alta o edición de contenido (texto, video o mentefacto). El archivo `multimedia` lo valida SubidaSegura por su contenido. */
class GuardarContenidoRequest extends SolicitudApi
{
    public function rules(): array
    {
        return [
            'tipo_subida' => ['required', Rule::in(['asignatura', 'modulo transversal', 'modulo e'])],
            'tipo_contenido' => ['required', Rule::in(['normal', 'video', 'metafacto'])],
            'asignatura' => ['required', ...$this->escalar(50)],
            'grado' => ['required', ...$this->escalar(50)],
            'tema' => ['required', ...$this->escalar(200)],
            'contenido' => [Rule::requiredIf(fn () => $this->input('tipo_contenido') === 'normal'), 'nullable', ...$this->escalar(20000000)],
        ];
    }

    public function messages(): array
    {
        return parent::messages() + [
            'tipo_subida.in' => 'El campo tipo_subida debe ser asignatura, modulo transversal o modulo e.',
            'tipo_contenido.in' => 'El campo tipo_contenido debe ser normal, video o metafacto.',
        ];
    }
}
