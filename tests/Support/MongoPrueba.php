<?php

namespace Tests\Support;

use MongoDB\BSON\ObjectId;
use MongoDB\Client;
use MongoDB\Database;

/**
 * Acceso a la base MongoDB de pruebas. Se niega a operar sobre cualquier base
 * cuyo nombre no termine en "_test", para no tocar nunca la base real.
 */
class MongoPrueba
{
    public static function base(): Database
    {
        $nombre = (string) config('mongo.database');

        if (! str_ends_with($nombre, '_test')) {
            throw new \RuntimeException(
                "Las pruebas solo pueden usar una base que termine en '_test' (configurada: '{$nombre}')."
            );
        }

        return (new Client(config('mongo.uri')))->selectDatabase($nombre);
    }

    public static function reiniciar(): void
    {
        $base = self::base();

        foreach ($base->listCollections() as $coleccion) {
            $base->dropCollection($coleccion->getName());
        }
    }

    /**
     * @return array<string, array{_id: ObjectId, correo: string, password: string, tipo_registro: string}>
     */
    public static function sembrarUsuarios(): array
    {
        $definiciones = [
            'estudiante' => ['correo' => 'estudiante@prueba.test', 'password' => 'Clave-Estudiante-1', 'estado' => 'Activo'],
            'docente' => ['correo' => 'docente@prueba.test', 'password' => 'Clave-Docente-1', 'estado' => 'Activo'],
            'administrador' => ['correo' => 'admin@prueba.test', 'password' => 'Clave-Admin-1'],
        ];

        $coleccion = self::base()->selectCollection('usuarios');
        $resultado = [];

        foreach ($definiciones as $rol => $datos) {
            $documento = $datos + [
                'nombre' => 'Usuario '.$rol,
                'imagen' => 'avatar.png',
                'tipo_registro' => $rol,
                'numero_comentarios' => 0,
            ];

            $id = $coleccion->insertOne($documento)->getInsertedId();

            $resultado[$rol] = [
                '_id' => $id,
                'correo' => $datos['correo'],
                'password' => $datos['password'],
                'tipo_registro' => $rol,
            ];
        }

        return $resultado;
    }

    /** Datos de sesión de un usuario sembrado, como los deja el login (para withSession). */
    public static function sesion(array $usuario, string $rol): array
    {
        return ['id' => (string) $usuario['_id'], 'logueado' => 'ok', 'tipo_registro' => $rol,
            'nombre' => $usuario['nombre'] ?? $rol, 'correo' => $usuario['correo'], 'imagen' => ''];
    }

    public static function sembrarContenido(int $n = 3): void
    {
        $documentos = [];

        for ($i = 1; $i <= $n; $i++) {
            $documentos[] = [
                'id' => $i,
                'id_contenido' => $i,
                'tipo_contenido' => 'N',
                'titulo' => "Célula eucariota {$i}",
                'titulo_sin_tilde' => "Celula eucariota {$i}",
                'contenido_texto' => 'La célula eucariota tiene núcleo',
                'contenido_texto_sin_tilde' => 'La celula eucariota tiene nucleo',
                'imagen' => '',
                'modulo' => 1,
                'grado' => '6',
                'asignatura' => 'Ciencias',
            ];
        }

        self::base()->selectCollection('contenido_busqueda')->insertMany($documentos);
    }
}
