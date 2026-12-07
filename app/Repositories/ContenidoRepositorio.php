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

    /** Quita comillas y guiones iniciales: en `$text` serían operadores (frase exacta, exclusión) y aquí todo es literal. */
    private function textoLiteral(string $texto): string
    {
        $texto = str_replace(['"', '\\'], ' ', $texto);

        return trim((string) preg_replace('/(^|\s)-+/u', '$1', $texto));
    }

    /** @return array<string, mixed> condición `$text` con los filtros de asignatura y grado */
    private function condicionRelevancia(string $texto, string $asignatura, string $grado): array
    {
        $match = ['$text' => ['$search' => $this->textoLiteral($texto), '$language' => 'spanish']];
        if ($y = $this->filtros($asignatura, $grado)) {
            $match['$and'] = $y;
        }

        return $match;
    }

    /**
     * Búsqueda por relevancia (índice de texto): mejores primero, con `id` como desempate para que las páginas sean estables.
     * Lanza la excepción del driver si falta el índice (`mongo:indices`); el servicio la atrapa y usa el camino anterior.
     *
     * @return array<int, object> cada resultado envuelto en `contenido_busqueda`
     */
    public function porRelevancia(string $texto, string $asignatura, string $grado, int $saltar, int $limite): array
    {
        // 1) Ids y puntaje sobre la copia liviana: leer los documentos reales (con imagen en base64) era lo que hacía lenta la consulta.
        $ids = [];
        foreach ($this->busquedaTexto()->aggregate([
            ['$match' => $this->condicionRelevancia($texto, $asignatura, $grado)],
            ['$project' => ['_id' => 0, 'id' => 1, '_puntaje' => ['$meta' => 'textScore']]],
            ['$sort' => ['_puntaje' => -1, 'id' => 1]],
            ['$skip' => $saltar],
            ['$limit' => $limite],
        ]) as $fila) {
            $ids[] = $fila->id;
        }
        if ($ids === []) {
            return [];
        }

        // 2) Los documentos de esa página, en el mismo orden.
        $porId = [];
        foreach ($this->col()->find(['id' => ['$in' => $ids]], ['projection' => ['_id' => 0]]) as $doc) {
            $porId[$doc->id] = $doc;
        }

        $resultados = [];
        foreach ($ids as $id) {
            if (isset($porId[$id])) {
                $resultados[] = (object) ['contenido_busqueda' => $porId[$id]];
            }
        }

        return $resultados;
    }

    /**
     * Contenidos por id (con los filtros de asignatura y grado), en el orden pedido y envueltos en `contenido_busqueda`.
     *
     * @param  array<int, int>  $ids
     * @return array<int, object>
     */
    public function porIds(array $ids, string $asignatura, string $grado): array
    {
        if ($ids === []) {
            return [];
        }

        $condicion = ['id' => ['$in' => array_values($ids)]];
        if ($y = $this->filtros($asignatura, $grado)) {
            $condicion['$and'] = $y;
        }

        $porId = [];
        foreach ($this->col()->find($condicion, ['projection' => ['_id' => 0]]) as $doc) {
            $porId[$doc->id] = $doc;
        }

        $resultados = [];
        foreach ($ids as $id) {
            if (isset($porId[$id])) {
                $resultados[] = (object) ['contenido_busqueda' => $porId[$id]];
            }
        }

        return $resultados;
    }

    public function contarPorRelevancia(string $texto, string $asignatura, string $grado): int
    {
        return $this->busquedaTexto()->countDocuments($this->condicionRelevancia($texto, $asignatura, $grado));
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
        $this->busquedaTexto()->insertOne($this->livianoParaTexto($documento));
    }

    /** Copia liviana del índice (sin imagen) donde actúa el índice de texto. */
    private function busquedaTexto(): Collection
    {
        return $this->conexion->coleccion('busqueda_texto');
    }

    /** @return array<string, mixed> */
    private function livianoParaTexto(array|object $documento): array
    {
        $d = (array) $documento;

        return [
            'id' => $d['id'] ?? null,
            'titulo' => $d['titulo'] ?? '',
            'contenido_texto' => $d['contenido_texto'] ?? '',
            'asignatura' => $d['asignatura'] ?? null,
            'grado' => $d['grado'] ?? null,
        ];
    }

    /** Vuelve a llenar `busqueda_texto` desde `contenido_busqueda` (sin imagen). Devuelve cuántos documentos copió. */
    public function reconstruirBusquedaTexto(): int
    {
        $destino = $this->busquedaTexto();
        $destino->deleteMany([]);

        $n = 0;
        $lote = [];
        foreach ($this->col()->find([], ['projection' => ['_id' => 0, 'id' => 1, 'titulo' => 1, 'contenido_texto' => 1, 'asignatura' => 1, 'grado' => 1]]) as $doc) {
            $lote[] = $this->livianoParaTexto($doc);
            if (count($lote) === 500) {
                $destino->insertMany($lote);
                $n += count($lote);
                $lote = [];
            }
        }
        if ($lote) {
            $destino->insertMany($lote);
            $n += count($lote);
        }

        return $n;
    }

    /** @return iterable<object> id, título y texto de cada contenido del índice (sin la imagen) */
    public function paraVectorizar(): iterable
    {
        return $this->col()->find([], ['projection' => ['_id' => 0, 'id' => 1, 'titulo' => 1, 'contenido_texto' => 1], 'sort' => ['id' => 1]]);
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
        $filtro = ['id_contenido' => $idContenido, 'tipo_contenido' => $tipo];
        $doc = $this->col()->findOne($filtro, ['projection' => ['id' => 1]]);
        if ($doc !== null) {
            $this->busquedaTexto()->deleteMany(['id' => $doc->id]);
            $this->conexion->coleccion('busqueda_vectores')->deleteMany(['id' => $doc->id]);
        }
        $this->col()->deleteOne($filtro);
    }

    /** Asignatura, grado y título de un contenido del índice (sin el texto ni la imagen). */
    public function resumenIndice(string $tipo, int $id): ?object
    {
        return $this->col()->findOne(['id_contenido' => $id, 'tipo_contenido' => $tipo], ['projection' => ['asignatura' => 1, 'grado' => 1, 'titulo' => 1]]);
    }

    /**
     * Título y texto plano de un contenido del índice (sin la imagen, que pesa mucho).
     *
     * @return array{titulo: string, texto: string}|null
     */
    public function textoDeContenido(string $tipo, int $idContenido): ?array
    {
        $doc = $this->col()->findOne(['id_contenido' => $idContenido, 'tipo_contenido' => $tipo], ['projection' => ['titulo' => 1, 'contenido_texto' => 1]]);

        return $doc === null ? null : ['titulo' => (string) ($doc->titulo ?? ''), 'texto' => (string) ($doc->contenido_texto ?? '')];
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
