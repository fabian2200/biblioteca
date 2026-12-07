<?php

namespace App\Repositories;

use App\Support\Entrada;

class FavoritoRepositorio extends Repositorio
{
    protected string $coleccion = 'favoritos';

    /** El id del contenido se guardó como número o como texto según la versión del cliente. */
    private function contenido(int $idContenido): array
    {
        return ['$in' => [$idContenido, (string) $idContenido]];
    }

    /** @return array<int, object> */
    public function deUsuario(string $idUsuario, string $texto = ''): array
    {
        $filtro = ['id_usuario' => $this->dueno($idUsuario)];
        if ($texto !== '' && $texto !== 'todo') {
            $filtro['titulo'] = ['$regex' => Entrada::patron($texto), '$options' => 'i'];
        }

        return $this->buscar($filtro);
    }

    public function existe(string $idUsuario, int $idContenido): bool
    {
        return $this->col()->countDocuments(['id_usuario' => $this->dueno($idUsuario), 'id_contenido' => $this->contenido($idContenido)]) > 0;
    }

    /** Agrega el favorito si aún no lo tiene (no duplica). */
    public function agregar(string $idUsuario, int $idContenido, string $titulo, string $ruta): void
    {
        if ($this->existe($idUsuario, $idContenido)) {
            return;
        }

        $this->insertar([
            'id_usuario' => new \MongoDB\BSON\ObjectId($idUsuario),
            'id_contenido' => $idContenido,
            'titulo' => $titulo,
            'ruta' => $ruta,
            'fecha' => date('Y-m-d'),
        ]);
    }

    public function quitar(string $idUsuario, int $idContenido): void
    {
        $this->col()->deleteMany(['id_usuario' => $this->dueno($idUsuario), 'id_contenido' => $this->contenido($idContenido)]);
    }

    /** @param array<int, \MongoDB\BSON\ObjectId> $ids */
    public function quitarSeleccion(string $idUsuario, array $ids): int
    {
        return $this->col()->deleteMany(['_id' => ['$in' => $ids], 'id_usuario' => $this->dueno($idUsuario)])->getDeletedCount();
    }

    public function quitarTodos(string $idUsuario): int
    {
        return $this->col()->deleteMany(['id_usuario' => $this->dueno($idUsuario)])->getDeletedCount();
    }
}
