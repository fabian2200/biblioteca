<?php

namespace App\Support;

use MongoDB\Database;

/**
 * Índices de las consultas frecuentes (medidos con scripts/bench_busqueda.php sobre 20.000 documentos:
 * porTitulo con filtros 2,3 → 0,8 ms y COLLSCAN → IXSCAN; siguienteIdIndice 24 → 0,3 ms).
 * `crear()` es idempotente: createIndex no hace nada si el índice ya existe igual.
 */
class IndicesMongo
{
    /** @var array<string, array<string, array{0: array<string, int>, 1?: array<string, mixed>}>> colección => nombre => [claves, opciones] */
    public const LISTA = [
        'contenido_busqueda' => [
            'asignatura_grado' => [['asignatura' => 1, 'grado' => 1]],
            'id' => [['id' => 1]],
        ],
        // Copia liviana (sin imagen) de contenido_busqueda para la búsqueda por relevancia (N1): el título pesa 10 veces más que
        // el cuerpo; en español (raíces, sin distinguir tildes). Se mantiene al indexar y se llena con `busqueda:reconstruir`.
        'busqueda_texto' => [
            'texto' => [['titulo' => 'text', 'contenido_texto' => 'text'], ['weights' => ['titulo' => 10, 'contenido_texto' => 1], 'default_language' => 'spanish']],
            'id' => [['id' => 1]],
        ],
        // Vectores de significado (N4), llenados con `busqueda:vectorizar`.
        'busqueda_vectores' => [
            'id' => [['id' => 1]],
        ],
        // Consultas de contenido (N12): sin usuario, solo para estadísticas de uso.
        'consultas_contenido' => [
            'fecha' => [['fecha' => 1]],
            'contenido' => [['tipo' => 1, 'id_contenido' => 1]],
        ],
        'busquedas_globales' => [
            'fecha' => [['fecha' => 1]],
        ],
        'usuarios' => [
            'correo' => [['correo' => 1]],
        ],
        'favoritos' => [
            'usuario_contenido' => [['id_usuario' => 1, 'id_contenido' => 1]],
        ],
        'busquedas' => [
            'usuario_dia' => [['id_usuario' => 1, 'dia' => 1]],
        ],
        'notificaciones' => [
            'usuario' => [['id_usuario' => 1]],
        ],
        'cont_documento' => [
            'id' => [['id' => 1]],
            'contenido' => [['contenido' => 1]],
        ],
        'cont_documento_modulos' => [
            'id' => [['id' => 1]],
            'contenido' => [['contenido' => 1]],
        ],
    ];

    /** @return array<string, int> colección => índices asegurados */
    public function crear(Database $base): array
    {
        $hechos = [];
        foreach (self::LISTA as $coleccion => $indices) {
            foreach ($indices as $nombre => $def) {
                $base->selectCollection($coleccion)->createIndex($def[0], ['name' => $nombre] + ($def[1] ?? []));
                $hechos[$coleccion] = ($hechos[$coleccion] ?? 0) + 1;
            }
        }

        return $hechos;
    }
}
