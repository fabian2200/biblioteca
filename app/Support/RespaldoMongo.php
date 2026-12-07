<?php

namespace App\Support;

use MongoDB\BSON\Document;
use MongoDB\Database;

/**
 * Respaldo y restauración de una base MongoDB en archivos JSON Lines
 * (un documento por línea, BSON extendido canónico, con manifiesto de conteos).
 */
class RespaldoMongo
{
    private const LOTE = 1000;

    /**
     * @return array<string, int> colección => documentos respaldados
     */
    public function respaldar(Database $base, string $destino): array
    {
        $nombres = [];
        foreach ($base->listCollections() as $coleccion) {
            $nombres[] = $coleccion->getName();
        }

        if ($nombres === []) {
            throw new \RuntimeException("La base '{$base->getDatabaseName()}' no tiene colecciones que respaldar.");
        }

        if (! is_dir($destino) && ! mkdir($destino, 0777, true) && ! is_dir($destino)) {
            throw new \RuntimeException("No se pudo crear la carpeta de respaldo '{$destino}'.");
        }

        $conteos = [];

        foreach ($nombres as $nombre) {
            $archivo = fopen("{$destino}/{$nombre}.jsonl", 'wb');
            $cuenta = 0;

            $cursor = $base->selectCollection($nombre)->find([], [
                'typeMap' => ['root' => 'bson', 'document' => 'bson', 'array' => 'bson'],
            ]);

            foreach ($cursor as $documento) {
                fwrite($archivo, $documento->toCanonicalExtendedJSON()."\n");
                $cuenta++;
            }

            fclose($archivo);
            $conteos[$nombre] = $cuenta;
        }

        file_put_contents("{$destino}/manifiesto.json", json_encode([
            'base' => $base->getDatabaseName(),
            'fecha' => date(DATE_ATOM),
            'colecciones' => $conteos,
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        return $conteos;
    }

    /**
     * @return array<string, int> colección => documentos restaurados
     */
    public function restaurar(string $carpeta, Database $base): array
    {
        $rutaManifiesto = "{$carpeta}/manifiesto.json";

        if (! is_file($rutaManifiesto)) {
            throw new \RuntimeException("No existe manifiesto.json en '{$carpeta}'.");
        }

        $esperados = json_decode(file_get_contents($rutaManifiesto), true)['colecciones'] ?? [];
        $existentes = [];
        foreach ($base->listCollections() as $coleccion) {
            $existentes[] = $coleccion->getName();
        }

        // Antes de insertar nada: no se mezcla un respaldo con datos que ya existen.
        foreach (array_keys($esperados) as $nombre) {
            if (in_array($nombre, $existentes, true) && $base->selectCollection($nombre)->countDocuments([]) > 0) {
                throw new \RuntimeException("La colección '{$nombre}' de '{$base->getDatabaseName()}' ya contiene datos; no se restaura encima.");
            }
        }

        $restaurados = [];

        foreach ($esperados as $nombre => $esperado) {
            if (! in_array($nombre, $existentes, true)) {
                $base->createCollection($nombre);
            }

            $coleccion = $base->selectCollection($nombre);
            $archivo = fopen("{$carpeta}/{$nombre}.jsonl", 'rb');
            $lote = [];

            while (($linea = fgets($archivo)) !== false) {
                $linea = trim($linea);
                if ($linea === '') {
                    continue;
                }

                $lote[] = Document::fromJSON($linea);

                if (count($lote) === self::LOTE) {
                    $coleccion->insertMany($lote);
                    $lote = [];
                }
            }

            if ($lote !== []) {
                $coleccion->insertMany($lote);
            }

            fclose($archivo);

            $cuenta = $coleccion->countDocuments([]);
            if ($cuenta !== $esperado) {
                throw new \RuntimeException("La colección '{$nombre}' quedó con {$cuenta} documentos y el manifiesto esperaba {$esperado}.");
            }

            $restaurados[$nombre] = $cuenta;
        }

        return $restaurados;
    }
}
