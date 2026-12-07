<?php

namespace App\Repositories;

use App\Support\Cronologia;
use App\Support\Entrada;
use MongoDB\BSON\ObjectId;

class RecomendacionRepositorio extends Repositorio
{
    protected string $coleccion = 'recomendaciones';

    private function titulo(string $texto): array
    {
        return $texto !== '' && $texto !== 'todo' ? ['titulo' => ['$regex' => Entrada::patron($texto), '$options' => 'i']] : [];
    }

    /**
     * Las que envió el docente, con los alumnos destinatarios (datos públicos).
     *
     * @return array<int, object>
     */
    public function enviadas(string $idDocente, string $texto, UsuarioRepositorio $usuarios): array
    {
        $lista = $this->buscar(['id_profesor' => $this->dueno($idDocente)] + $this->titulo($texto));

        foreach ($lista as $r) {
            $r->alumnos_recomendados = [];
            foreach ($r->estudiantes ?? [] as $idAlumno) {
                $alumno = $usuarios->publico($idAlumno);
                if ($alumno !== null) {
                    $r->alumnos_recomendados[] = $alumno;
                }
            }
        }

        return Cronologia::masRecientesPrimero($lista);
    }

    /**
     * Las dirigidas al estudiante, con el docente que las envió (datos públicos).
     *
     * @return array<int, object>
     */
    public function recibidas(string $idEstudiante, string $texto, UsuarioRepositorio $usuarios): array
    {
        $lista = $this->buscar(['estudiantes' => $idEstudiante] + $this->titulo($texto));

        foreach ($lista as $r) {
            $r->profesor = isset($r->id_profesor) ? $usuarios->publico($r->id_profesor) : null;
        }

        return Cronologia::masRecientesPrimero($lista);
    }

    /** Registra una recomendación del docente a varios estudiantes. */
    public function crear(string $idDocente, array $idsEstudiantes, string $titulo, string $ruta): void
    {
        $this->insertar([
            'estudiantes' => $idsEstudiantes,
            'id_profesor' => new ObjectId($idDocente),
            'titulo' => $titulo,
            'ruta' => $ruta,
            'fecha' => date('d/m/Y'),
            'horas' => date('H:i:s'),
        ]);
    }
}
