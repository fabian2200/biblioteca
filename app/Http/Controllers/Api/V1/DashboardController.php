<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\EstadisticasService;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __construct(private EstadisticasService $estadisticas)
    {
    }

    public function dashboard(): JsonResponse
    {
        return response()->json($this->estadisticas->dashboard());
    }

    public function estadisticas(): JsonResponse
    {
        return response()->json($this->estadisticas->estadisticas());
    }
}
