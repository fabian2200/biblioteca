<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;
use MongoDB\Operation\FindOneAndUpdate;

/** Cola de tareas en segundo plano (colección tareas). Estados: pendiente, en_proceso, completada, fallida. */
class TareaRepositorio extends Repositorio
{
    protected string $coleccion = 'tareas';

    public function crear(string $tipo, array $datos, string $idUsuario): string
    {
        $ahora = time();

        return $this->insertar([
            'tipo' => $tipo, 'datos' => $datos, 'id_usuario' => $idUsuario, 'estado' => 'pendiente', 'intentos' => 0,
            'resultado' => null, 'error' => null, 'creada' => $ahora, 'actualizada' => $ahora,
        ]);
    }

    /** @return array{pendientes: int, en_proceso: int, fallidas: int, mas_antigua_s: ?int} */
    public function resumen(): array
    {
        $r = ['pendientes' => 0, 'en_proceso' => 0, 'fallidas' => 0, 'mas_antigua_s' => null];
        foreach ($this->col()->aggregate([['$group' => ['_id' => '$estado', 'n' => ['$sum' => 1], 'primera' => ['$min' => '$creada']]]])->toArray() as $fila) {
            $g = (object) $fila;
            match ($g->_id) {
                'pendiente' => [$r['pendientes'], $r['mas_antigua_s']] = [(int) $g->n, max(0, time() - (int) $g->primera)],
                'en_proceso' => $r['en_proceso'] = (int) $g->n,
                'fallida' => $r['fallidas'] = (int) $g->n,
                default => null,
            };
        }

        return $r;
    }

    /** Id de una tarea pendiente de ese tipo (para no encolar dos iguales), o null. */
    public function pendienteDeTipo(string $tipo): ?string
    {
        $t = $this->col()->findOne(['tipo' => $tipo, 'estado' => 'pendiente'], ['projection' => ['_id' => 1]]);

        return $t === null ? null : (string) ((object) $t)->_id;
    }

    /** Toma la tarea pendiente más antigua de forma atómica (dos procesos nunca reciben la misma). */
    public function reclamar(): ?object
    {
        return $this->col()->findOneAndUpdate(
            ['estado' => 'pendiente'],
            ['$set' => ['estado' => 'en_proceso', 'actualizada' => time()], '$inc' => ['intentos' => 1]],
            ['sort' => ['creada' => 1, '_id' => 1], 'returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER],
        );
    }

    public function completar(string $id, array $resultado): void
    {
        $this->actualizar($id, ['estado' => 'completada', 'resultado' => $resultado, 'error' => null, 'actualizada' => time()]);
    }

    /** @param bool $definitiva true: queda fallida; false: vuelve a la cola para otro intento */
    public function fallar(string $id, string $mensaje, bool $definitiva): void
    {
        $this->actualizar($id, ['estado' => $definitiva ? 'fallida' : 'pendiente', 'error' => $mensaje, 'actualizada' => time()]);
    }

    public function liberarCaducadas(int $segundos): int
    {
        return $this->col()->updateMany(
            ['estado' => 'en_proceso', 'actualizada' => ['$lt' => time() - $segundos]],
            ['$set' => ['estado' => 'pendiente', 'actualizada' => time()]],
        )->getModifiedCount();
    }

    /** Borra las completadas con más de N días. */
    public function purgar(int $dias): int
    {
        return $this->col()->deleteMany(['estado' => 'completada', 'actualizada' => ['$lt' => time() - $dias * 86400]])->getDeletedCount();
    }

    /** La tarea solo si es de ese usuario (un id mal formado o ajeno es «no existe»). */
    public function deUsuario(string $id, string $idUsuario): ?object
    {
        if (! preg_match('/^[0-9a-f]{24}$/i', $id)) {
            return null;
        }

        return $this->col()->findOne(['_id' => new ObjectId($id), 'id_usuario' => $idUsuario]);
    }
}
