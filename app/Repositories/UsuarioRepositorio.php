<?php

namespace App\Repositories;

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\Regex;

class UsuarioRepositorio extends Repositorio
{
    protected string $coleccion = 'usuarios';

    /**
     * Usuario por su identificador. El campo sigue llamándose `correo`, pero guarda el nombre de usuario
     * o, en cuentas antiguas, el correo. La búsqueda no distingue mayúsculas y es del valor completo.
     */
    public function porCorreo(string $correo): ?object
    {
        $filtro = $this->filtroIdentificador($correo);

        return $filtro === null ? null : $this->col()->findOne($filtro);
    }

    /** ¿Hay otro usuario (distinto de $idPropio) con ese identificador (sin distinguir mayúsculas)? */
    public function correoEnUso(string $correo, string $idPropio): bool
    {
        $filtro = $this->filtroIdentificador($correo);
        if ($filtro === null) {
            return false;
        }

        return $this->col()->findOne($filtro + ['_id' => ['$ne' => new ObjectId($idPropio)]]) !== null;
    }

    /**
     * Filtro `correo` anclado (^...$) e insensible a mayúsculas. El texto se escapa con preg_quote
     * para que ni «.» ni otros símbolos actúen como expresión regular; `ana` no coincide con `ana.2` ni `xana`.
     */
    private function filtroIdentificador(string $correo): ?array
    {
        $correo = trim($correo);
        if ($correo === '') {
            return null;
        }

        return ['correo' => new Regex('^'.preg_quote($correo, '/').'$', 'i')];
    }

    /** Ficha del usuario sin la contraseña. */
    public function ficha(string $id): ?object
    {
        return $this->col()->findOne(['_id' => new ObjectId($id)], ['projection' => ['password' => 0]]);
    }

    public function fijarPassword(string $id, string $hash): void
    {
        $this->col()->updateOne(['_id' => new ObjectId($id)], ['$set' => ['password' => $hash]]);
    }

    /** Estudiantes de un grado, grupo y jornada (datos públicos; para compartir contenido o invitar a un foro). */
    public function estudiantesDe(string $grado, string $grupo, string $jornada): array
    {
        return $this->col()->find(
            ['tipo_registro' => 'estudiante', 'grado' => $grado, 'grupo' => $grupo, 'jornada' => $jornada],
            ['projection' => ['nombre' => 1, 'imagen' => 1, 'grado' => 1, 'grupo' => 1, 'jornada' => 1]]
        )->toArray();
    }

    public function sumarComentarios(mixed $id, int $delta): void
    {
        try {
            $oid = $id instanceof ObjectId ? $id : new ObjectId((string) $id);
        } catch (\Throwable) {
            return;
        }

        $this->col()->updateOne(['_id' => $oid], ['$inc' => ['numero_comentarios' => $delta]]);
    }

    /**
     * Los miembros más activos (publicaciones + comentarios), con datos públicos.
     *
     * @param  array<string, int>  $publicaciones  conteo de publicaciones por id de usuario
     * @return array<int, object>
     */
    public function masActivos(array $publicaciones, int $limite): array
    {
        $usuarios = $this->col()->find([], ['projection' => ['nombre' => 1, 'imagen' => 1, 'tipo_registro' => 1, 'numero_comentarios' => 1]])->toArray();

        foreach ($usuarios as $usuario) {
            $usuario->numeroDePublicaciones = $publicaciones[(string) $usuario->_id] ?? 0;
            $usuario->numeroIteraciones = $usuario->numeroDePublicaciones + (int) ($usuario->numero_comentarios ?? 0);
        }
        usort($usuarios, fn ($a, $b) => $b->numeroIteraciones <=> $a->numeroIteraciones);

        return array_slice($usuarios, 0, $limite);
    }

    /** Datos que se pueden mostrar a otros usuarios (nunca contraseña ni correo). Acepta ObjectId o su texto. */
    public function publico(mixed $id): ?object
    {
        try {
            $oid = $id instanceof ObjectId ? $id : new ObjectId((string) $id);
        } catch (\Throwable) {
            return null;
        }

        return $this->col()->findOne(['_id' => $oid], ['projection' => ['nombre' => 1, 'imagen' => 1, 'grado' => 1, 'grupo' => 1, 'jornada' => 1, 'tipo_registro' => 1]]);
    }

    /** Usuarios de un perfil (docente o estudiante), sin contraseña. */
    public function dePerfil(string $perfil): array
    {
        return $this->col()->find(['tipo_registro' => $perfil], ['projection' => ['password' => 0]])->toArray();
    }

    /** Usuario con ese `_id` y ese perfil, o null. */
    public function dePerfilPorId(string $perfil, string $id): ?object
    {
        return $this->col()->findOne(['_id' => new ObjectId($id), 'tipo_registro' => $perfil]);
    }

    public function crear(array $documento): void
    {
        $this->col()->insertOne($documento);
    }
}
