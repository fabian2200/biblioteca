<?php

namespace App\Repositories;

use App\Support\Entrada;
use MongoDB\BSON\ObjectId;

/** Videos y mentefactos (colección `multimedia`). Los textos de búsqueda se tratan siempre como literal. */
class MultimediaRepositorio extends Repositorio
{
    protected string $coleccion = 'multimedia';

    private function filtroTema(string $tipo, string $texto, string $asignatura = 'no', string $grado = 'no'): array
    {
        $y = [['tipo_multimedia' => $tipo]];
        if ($asignatura !== 'no') {
            $y[] = ['asignatura' => $asignatura];
        }
        if ($grado !== 'no') {
            $y[] = ['grado' => $grado];
        }

        return [
            '$and' => $y,
            '$or' => [
                ['tema' => ['$regex' => Entrada::patron($texto), '$options' => 'i']],
                ['tema_sin_tilde' => ['$regex' => Entrada::patron($texto), '$options' => 'i']],
            ],
        ];
    }

    /** @return array<int, object> videos que coinciden, cada uno envuelto en `contenido_busqueda`. */
    public function videos(string $texto, string $asignatura, string $grado, int $saltar, int $limite): array
    {
        return $this->col()->aggregate([
            ['$match' => $this->filtroTema('video', $texto, $asignatura, $grado)],
            ['$project' => ['_id' => 0, 'contenido_busqueda' => '$$ROOT']],
            ['$skip' => $saltar],
            ['$limit' => $limite],
        ])->toArray();
    }

    public function contarVideos(string $texto, string $asignatura, string $grado): int
    {
        return $this->col()->countDocuments($this->filtroTema('video', $texto, $asignatura, $grado));
    }

    /** @return array<int, object> mentefactos que coinciden, cada uno envuelto en `datos`. */
    public function mentefactosPorTema(string $texto, int $saltar, int $limite): array
    {
        return $this->col()->aggregate([
            ['$match' => $this->filtroTema('metafacto', $texto)],
            ['$project' => ['_id' => 0, 'datos' => '$$ROOT']],
            ['$skip' => $saltar],
            ['$limit' => $limite],
        ])->toArray();
    }

    /** @return array<int, object> */
    public function mentefactosDeAsignatura(string $asignatura): array
    {
        return $this->col()->find(['asignatura' => $asignatura, 'tipo_multimedia' => 'metafacto'])->toArray();
    }

    /** Registra un video o mentefacto; el usuario que lo registra se guarda como ObjectId cuando es un id de Mongo. */
    public function crear(array $documento, string $idUsuario): void
    {
        $this->col()->insertOne($documento + ['id_usuario_registra' => $this->idUsuario($idUsuario)]);
    }

    public function deUsuario(string $idUsuario): array
    {
        return $this->col()->find(['id_usuario_registra' => $this->dueno($idUsuario)])->toArray();
    }

    public function porOid(ObjectId $oid): ?object
    {
        return $this->col()->findOne(['_id' => $oid]);
    }

    public function borrarPorOid(ObjectId $oid): void
    {
        $this->col()->deleteOne(['_id' => $oid]);
    }
}
