<?php

namespace App\Repositories;

use App\Support\Entrada;
use MongoDB\BSON\ObjectId;

class BusquedaRepositorio extends Repositorio
{
    protected string $coleccion = 'busquedas';

    /**
     * Historial agrupado por día (el más reciente primero); cada grupo trae `busquedas_dia`.
     *
     * @return array<int, object>
     */
    public function porDia(string $idUsuario, string $texto = ''): array
    {
        $filtro = ['id_usuario' => $this->dueno($idUsuario)];
        if ($texto !== '' && $texto !== 'todo') {
            $filtro['texto_busqueda'] = ['$regex' => Entrada::patron($texto), '$options' => 'i'];
        }

        $grupos = $this->col()->aggregate([
            ['$match' => $filtro],
            ['$group' => ['_id' => '$dia', 'fecha' => ['$first' => '$fecha'], 'cantidad' => ['$sum' => 1]]],
            ['$sort' => ['fecha' => -1]],
        ])->toArray();

        foreach ($grupos as $grupo) {
            $grupo->busquedas_dia = $this->col()->aggregate([
                ['$match' => $filtro + ['dia' => $grupo->_id]],
                ['$sort' => ['hora' => -1]],
            ])->toArray();
        }

        return $grupos;
    }

    /** Borra las búsquedas del usuario desde una fecha (Y-m-d) o todas si es null. */
    public function borrarDesde(string $idUsuario, ?string $fecha): int
    {
        $filtro = ['id_usuario' => $this->dueno($idUsuario)];
        if ($fecha !== null) {
            $filtro['fecha'] = ['$gte' => $fecha];
        }

        return $this->col()->deleteMany($filtro)->getDeletedCount();
    }

    /** @param array<int, ObjectId> $ids */
    public function borrarSeleccion(string $idUsuario, array $ids): int
    {
        return $this->col()->deleteMany(['_id' => ['$in' => $ids], 'id_usuario' => $this->dueno($idUsuario)])->getDeletedCount();
    }

    /** Registra una búsqueda en el historial del usuario. */
    public function registrar(string $idUsuario, array $datos): void
    {
        $this->col()->insertOne(['id_usuario' => $this->idUsuario($idUsuario)] + $datos);
    }

    /** Registra una búsqueda anónima (estadísticas del panel). */
    public function registrarGlobal(array $datos): void
    {
        $this->conexion->coleccion('busquedas_globales')->insertOne($datos);
    }
}
