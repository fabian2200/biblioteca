<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

class ApunteRepositorio extends Repositorio
{
    protected string $coleccion = 'apuntes';

    /** @return array<int, object> */
    public function deUsuario(string $idUsuario): array
    {
        return $this->buscar(['id_usuario' => $this->dueno($idUsuario)]);
    }

    public function contar(string $idUsuario): int
    {
        return $this->col()->countDocuments(['id_usuario' => $this->dueno($idUsuario)]);
    }

    /** El apunte del usuario sobre ese contenido, si existe. */
    public function delContenido(string $idUsuario, int $idContenido, string $tipo): ?object
    {
        return $this->col()->findOne([
            'id_usuario' => $this->dueno($idUsuario),
            'id_contenido' => ['$in' => [$idContenido, (string) $idContenido]],
            'tipo_contenido' => $tipo,
        ]);
    }

    /** Crea o actualiza el apunte propio sobre ese contenido; nunca toca el de otro usuario. */
    public function guardar(string $idUsuario, int $idContenido, string $tipo, array $campos): void
    {
        $existente = $this->delContenido($idUsuario, $idContenido, $tipo);
        $campos += ['fecha' => date('d/m/Y'), 'horas' => date('H:i:s')];

        if ($existente) {
            $this->col()->updateOne(['_id' => $existente->_id], ['$set' => $campos]);

            return;
        }

        $this->insertar($campos + [
            'id_usuario' => new ObjectId($idUsuario),
            'id_contenido' => $idContenido,
            'tipo_contenido' => $tipo,
        ]);
    }
}
