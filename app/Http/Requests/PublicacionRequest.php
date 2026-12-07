<?php

namespace App\Http\Requests;

/** guardar-publicacion y editar-publicacion. El campo `imagen` (archivo) no se valida aquí: lo controla SubidaSegura. */
class PublicacionRequest extends SolicitudApi
{
    public function rules(): array
    {
        return ['detalle' => ['required', ...$this->escalar(5000)]];
    }
}
