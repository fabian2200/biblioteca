<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\TareaRepositorio;
use Throwable;

/** N6: ejecuta trabajos pesados en línea o, con TAREAS_SEGUNDO_PLANO, los deja en la cola para `tareas:procesar`. */
class TareasService
{
    /** @var array<string, callable> */
    private array $manejadores = [];

    public function __construct(private TareaRepositorio $tareas) {}

    public function registrar(string $tipo, callable $manejador): void
    {
        $this->manejadores[$tipo] = $manejador;
    }

    /** @return array{id: string, estado: string, resultado: ?array} */
    public function encolar(string $tipo, array $datos, string $idUsuario, bool $unica = false): array
    {
        $id = ($unica ? $this->tareas->pendienteDeTipo($tipo) : null) ?? $this->tareas->crear($tipo, $datos, $idUsuario);
        if (! config('tareas.segundo_plano')) {
            $this->ejecutar($this->tareas->reclamar(), enLinea: true);
        }
        $t = $this->tareas->deUsuario($id, $idUsuario);

        return ['id' => $id, 'estado' => (string) $t->estado, 'resultado' => $this->arreglo($t->resultado ?? null)];
    }

    /** @return array{id: string, tipo: string, estado: string, resultado: ?array, error: ?string} */
    public function estado(string $id, string $idUsuario): array
    {
        $t = $this->tareas->deUsuario($id, $idUsuario) ?? throw new ErrorDeNegocio(404, 'La tarea no existe.');

        return ['id' => (string) $t->_id, 'tipo' => (string) $t->tipo, 'estado' => (string) $t->estado, 'resultado' => $this->arreglo($t->resultado ?? null), 'error' => $t->error ?? null];
    }

    /** Ejecuta la siguiente tarea pendiente; false si no había. */
    public function procesarUna(): bool
    {
        $t = $this->tareas->reclamar();
        if ($t === null) {
            return false;
        }
        $this->ejecutar($t, enLinea: false);

        return true;
    }

    private function ejecutar(?object $t, bool $enLinea): void
    {
        if ($t === null) {
            return;
        }
        $id = (string) $t->_id;
        try {
            $manejador = $this->manejadores[$t->tipo] ?? throw new \RuntimeException('Tipo de tarea desconocido.');
            $this->tareas->completar($id, $manejador($this->arreglo($t->datos ?? []) ?? []));
        } catch (Throwable $e) {
            // En línea no se reintenta: el usuario está esperando y el error se le devuelve como estado «fallida».
            $definitiva = $enLinea || (int) $t->intentos >= (int) config('tareas.intentos');
            $this->tareas->fallar($id, mb_substr($e->getMessage(), 0, 200), $definitiva);
        }
    }

    private function arreglo(mixed $v): ?array
    {
        if ($v === null) {
            return null;
        }

        return json_decode(json_encode($v), true);
    }
}
