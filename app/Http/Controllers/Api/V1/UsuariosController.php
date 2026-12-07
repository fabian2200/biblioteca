<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\UsuarioAdminRequest;
use App\Services\AdministracionService;
use Illuminate\Http\JsonResponse;

/** Docentes y estudiantes (solo administrador). El perfil sale de la ruta, no del cuerpo. */
class UsuariosController extends Controller
{
    public function __construct(private AdministracionService $admin)
    {
    }

    public function docentes(): JsonResponse
    {
        return response()->json($this->admin->listar('docente'));
    }

    public function estudiantes(): JsonResponse
    {
        return response()->json($this->admin->listar('estudiante'));
    }

    public function crearDocente(UsuarioAdminRequest $request): JsonResponse
    {
        $this->admin->crear('docente', $request->validated());

        return response()->json(['Docente registrado correctamente.', 1, 'docente'], 201);
    }

    public function crearEstudiante(UsuarioAdminRequest $request): JsonResponse
    {
        $this->admin->crear('estudiante', $request->validated());

        return response()->json(['Estudiante registrado correctamente.', 1, 'estudiante'], 201);
    }

    public function editarDocente(UsuarioAdminRequest $request, string $id): JsonResponse
    {
        $this->admin->editar('docente', $id, $request->validated());

        return response()->json(['Docente modificado correctamente.', 1, 'docente']);
    }

    public function editarEstudiante(UsuarioAdminRequest $request, string $id): JsonResponse
    {
        $this->admin->editar('estudiante', $id, $request->validated());

        return response()->json(['Estudiante modificado correctamente.', 1, 'estudiante']);
    }
}
