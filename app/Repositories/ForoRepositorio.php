<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;

class ForoRepositorio extends Repositorio
{
    protected string $coleccion = 'foros';

    /** @return array<int, object> foros donde el estudiante está inscrito */
    public function deEstudiante(string $idEstudiante): array
    {
        return $this->buscar(['estudiantes' => $idEstudiante]);
    }

    /** @return array<int, object> */
    public function deProfesor(string $idProfesor): array
    {
        return $this->buscar(['id_profesor' => $this->dueno($idProfesor)]);
    }

    public function crear(array $foro): string
    {
        return $this->insertar($foro);
    }

    /** El foro que contiene ese comentario, o null. */
    public function deComentario(ObjectId $idComentario): ?object
    {
        return $this->col()->findOne(['comentarios._id' => $idComentario]);
    }

    public function agregarComentario(string $idForo, array $comentario): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($idForo)], ['$push' => ['comentarios' => $comentario]]);
    }

    public function reescribirComentario(string $idForo, ObjectId $idComentario, string $respuesta): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($idForo), 'comentarios._id' => $idComentario], ['$set' => ['comentarios.$.respuesta' => $respuesta]]);
    }

    public function quitarComentario(string $idForo, ObjectId $idComentario): int
    {
        return $this->col()->updateOne(['_id' => new ObjectId($idForo)], ['$pull' => ['comentarios' => ['_id' => $idComentario]]])->getModifiedCount();
    }

    public function agregarEstudiante(string $idForo, string $idEstudiante): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($idForo)], ['$push' => ['estudiantes' => $idEstudiante]]);
    }

    /** Contenido (documento o módulo) al que apunta la ruta `contenido/{id}/{N|M}`, o null. */
    public function contenidoDeRuta(?string $ruta): ?object
    {
        $partes = explode('/', (string) $ruta);
        if (count($partes) < 3 || ! ctype_digit($partes[1])) {
            return null;
        }

        return $this->conexion->coleccion($partes[2] === 'N' ? 'cont_documento' : 'cont_documento_modulos')->findOne(['id' => (int) $partes[1]]);
    }
}
