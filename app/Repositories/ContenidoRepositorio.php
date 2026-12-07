<?php

namespace App\Repositories;

use App\Support\Entrada;
use MongoDB\BSON\ObjectId;
use MongoDB\Collection;
use MongoDB\Operation\FindOneAndUpdate;

/**
 * Índice de búsqueda (`contenido_busqueda`) y documentos de contenido (`cont_documento` para asignaturas,
 * `cont_documento_modulos` para el resto). Los textos de búsqueda se tratan siempre como literal.
 */
class ContenidoRepositorio extends Repositorio
{
    protected string $coleccion = 'contenido_busqueda';

    private function documentos(string $tipoSubida): Collection
    {
        return $this->conexion->coleccion($tipoSubida === 'asignatura' ? 'cont_documento' : 'cont_documento_modulos');
    }

    /** @return array<int, array<string, string>> condiciones $and por asignatura y grado ('no' = sin filtro) */
    private function filtros(string $asignatura, string $grado): array
    {
        $y = [];
        if ($asignatura !== 'no') {
            $y[] = ['asignatura' => $asignatura];
        }
        if ($grado !== 'no') {
            $y[] = ['grado' => $grado];
        }

        return $y;
    }

    // ---- Índice de búsqueda ----

    /** @return array<int, object> coincidencias por título, cada una envuelta en `contenido_busqueda`. */
    public function porTitulo(string $texto, string $asignatura, string $grado, int $limite): array
    {
        $match = ['titulo' => ['$regex' => Entrada::patron($texto), '$options' => 'i']];
        if ($y = $this->filtros($asignatura, $grado)) {
            $match['$and'] = $y;
        }

        return $this->col()->aggregate([
            ['$match' => $match],
            ['$limit' => $limite],
            ['$project' => ['_id' => 0, 'contenido_busqueda' => '$$ROOT']],
        ])->toArray();
    }

    /**
     * Coincidencias por texto (palabra suelta rodeada de espacios) que no estén en $excluirIds.
     *
     * @param  array<int, mixed>  $excluirIds
     * @return array<int, object>
     */
    public function porTexto(string $texto, string $asignatura, string $grado, array $excluirIds, int $limite): array
    {
        $match = [
            'contenido_texto' => ['$regex' => ' '.Entrada::patron($texto).' ', '$options' => 'i'],
            'id' => ['$nin' => $excluirIds],
        ];
        if ($y = $this->filtros($asignatura, $grado)) {
            $match['$and'] = $y;
        }

        return $this->col()->aggregate([
            ['$match' => $match],
            ['$limit' => $limite],
            ['$project' => ['_id' => 0, 'contenido_busqueda' => '$$ROOT']],
        ])->toArray();
    }

    /** Documentos con título o texto coincidentes, contados en la base sin cargarlos. */
    public function contarCoincidencias(string $texto, string $asignatura, string $grado): int
    {
        $coincide = ['$or' => [
            ['titulo' => ['$regex' => Entrada::patron($texto), '$options' => 'i']],
            ['contenido_texto' => ['$regex' => ' '.Entrada::patron($texto).' ', '$options' => 'i']],
        ]];
        if ($y = $this->filtros($asignatura, $grado)) {
            $coincide['$and'] = $y;
        }

        return $this->col()->countDocuments($coincide);
    }

    /**
     * Candidatos para la búsqueda por palabras sueltas (sin la imagen, que pesa mucho).
     *
     * @return array<int, object>
     */
    public function candidatosPorPalabras(string $asignatura, string $grado): array
    {
        $match = ['modulo' => ['$ne' => null]];
        if ($y = $this->filtros($asignatura, $grado)) {
            $match['$and'] = $y;
        }

        return $this->col()->aggregate([
            ['$match' => $match],
            ['$project' => ['imagen' => 0]],
            ['$project' => ['_id' => 0, 'contenido_busqueda' => '$$ROOT']],
        ])->toArray();
    }

    /**
     * Imagen de cada contenido indicado.
     *
     * @param  array<int, mixed>  $ids
     * @return array<int|string, mixed> id => imagen
     */
    public function imagenesDe(array $ids): array
    {
        $imagenes = [];
        foreach ($this->col()->find(['id' => ['$in' => $ids]], ['projection' => ['_id' => 0, 'id' => 1, 'imagen' => 1]]) as $doc) {
            $imagenes[$doc->id] = $doc->imagen ?? null;
        }

        return $imagenes;
    }

    /** @return array<int, object> entradas del índice cuyo tema o título coincide, envueltas en `datos`. */
    public function porTema(string $texto, int $saltar, int $limite): array
    {
        return $this->col()->aggregate([
            ['$match' => ['$or' => [
                ['tema' => ['$regex' => Entrada::patron($texto), '$options' => 'i']],
                ['titulo' => ['$regex' => Entrada::patron($texto), '$options' => 'i']],
            ]]],
            ['$project' => ['_id' => 0, 'datos' => '$$ROOT']],
            ['$skip' => $saltar],
            ['$limit' => $limite],
        ])->toArray();
    }

    public function indexar(array $documento): void
    {
        $this->col()->insertOne($documento);
    }

    public function siguienteIdIndice(): int
    {
        $ultimo = $this->col()->findOne([], ['sort' => ['id' => -1], 'projection' => ['id' => 1]]);

        return $this->siguienteNumero('contenido_busqueda.id', (int) ($ultimo->id ?? 0));
    }

    /**
     * Número siguiente de un contador atómico (colección `contadores`). Primero se sube el contador hasta el mayor
     * número ya existente ($max) y luego se incrementa con findOneAndUpdate: dos altas simultáneas nunca reciben el mismo
     * número, y un número borrado no se reutiliza (favoritos y foros lo referencian).
     */
    private function siguienteNumero(string $clave, int $maximoExistente): int
    {
        $contadores = $this->conexion->coleccion('contadores');
        $contadores->updateOne(['_id' => $clave], ['$max' => ['valor' => $maximoExistente]], ['upsert' => true]);
        $nuevo = $contadores->findOneAndUpdate(['_id' => $clave], ['$inc' => ['valor' => 1]], ['returnDocument' => FindOneAndUpdate::RETURN_DOCUMENT_AFTER]);

        return (int) $nuevo->valor;
    }

    public function quitarDelIndice(int $idContenido, string $tipo): void
    {
        $this->col()->deleteOne(['id_contenido' => $idContenido, 'tipo_contenido' => $tipo]);
    }

    // ---- Documentos de contenido ----

    /** @return array<int, object> los documentos con ese número `id` (sin el usuario que los registró). */
    public function documentoPorNumero(string $tipoSubida, int $id): array
    {
        return $this->documentos($tipoSubida)->find(['id' => $id], ['projection' => ['id_usuario_registra' => 0]])->toArray();
    }

    /** Documento enlazado a un video por su número `contenido`. */
    public function documentoPorContenido(string $tipoSubida, int $contenido): ?object
    {
        return $this->documentos($tipoSubida)->findOne(['contenido' => $contenido]);
    }

    public function documentoPorOid(string $tipoSubida, ObjectId $oid): ?object
    {
        return $this->documentos($tipoSubida)->findOne(['_id' => $oid]);
    }

    /** @return array{0: int, 1: int} el siguiente `id` y el siguiente `contenido` libres */
    public function siguientesNumeros(string $tipoSubida): array
    {
        $col = $this->documentos($tipoSubida);
        $id = $col->findOne([], ['sort' => ['id' => -1], 'projection' => ['id' => 1]]);
        $contenido = $col->findOne([], ['sort' => ['contenido' => -1], 'projection' => ['contenido' => 1]]);

        return [
            $this->siguienteNumero($tipoSubida.'.id', (int) ($id->id ?? 0)),
            $this->siguienteNumero($tipoSubida.'.contenido', (int) ($contenido->contenido ?? 0)),
        ];
    }

    public function crearDocumento(string $tipoSubida, array $documento, string $idUsuario): void
    {
        $this->documentos($tipoSubida)->insertOne($documento + ['id_usuario_registra' => $this->idUsuario($idUsuario)]);
    }

    public function borrarDocumentoPorOid(string $tipoSubida, ObjectId $oid): void
    {
        $this->documentos($tipoSubida)->deleteOne(['_id' => $oid]);
    }

    public function borrarDocumentoPorContenido(string $tipoSubida, int $contenido): void
    {
        $this->documentos($tipoSubida)->deleteOne(['contenido' => $contenido]);
    }

    /**
     * Documentos registrados por el usuario, salvo los enlazados a videos (esos se listan como multimedia).
     *
     * @param  array<int, int>  $excluirContenidos
     * @return array<int, object>
     */
    public function delUsuario(string $tipoSubida, string $idUsuario, array $excluirContenidos): array
    {
        return $this->documentos($tipoSubida)->find([
            'id_usuario_registra' => $this->dueno($idUsuario),
            'contenido' => ['$nin' => $excluirContenidos],
        ])->toArray();
    }
}
