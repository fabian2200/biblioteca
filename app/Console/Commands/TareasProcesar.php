<?php

namespace App\Console\Commands;

use App\Repositories\TareaRepositorio;
use App\Services\TareasService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;

class TareasProcesar extends Command
{
    protected $signature = 'tareas:procesar {--una : Procesa lo pendiente y termina (para el Scheduler)} {--max=0 : Máximo de tareas (0 = sin límite)} {--espera=5 : Segundos de espera cuando no hay trabajo}';

    protected $description = 'Procesa la cola de tareas en segundo plano (PDF, vectorización) y limpia las caducadas y las antiguas.';

    public function handle(TareasService $tareas, TareaRepositorio $repo): int
    {
        $r = $repo->resumen();
        if (($r['mas_antigua_s'] ?? 0) > TareasEstado::ATASCADA_S) {
            Log::warning('Cola atascada: hay tareas pendientes desde hace '.$r['mas_antigua_s'].' s', $r);
        }
        $liberadas = $repo->liberarCaducadas((int) config('tareas.caducidad'));
        $purgadas = $repo->purgar((int) config('tareas.retencion_dias'));
        $max = (int) $this->option('max');
        $hechas = 0;
        $limite = time() + 55;   // encaja con el Scheduler por minuto

        while ($max === 0 || $hechas < $max) {
            if ($tareas->procesarUna()) {
                $hechas++;

                continue;
            }
            if ($this->option('una') || time() >= $limite) {
                break;
            }
            sleep(max(1, (int) $this->option('espera')));
        }
        $this->info("Procesadas: $hechas. Liberadas por caducidad: $liberadas. Purgadas: $purgadas.");

        return self::SUCCESS;
    }
}
