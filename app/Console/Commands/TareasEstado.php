<?php

namespace App\Console\Commands;

use App\Repositories\TareaRepositorio;
use Illuminate\Console\Command;

class TareasEstado extends Command
{
    /** Una pendiente más vieja que esto (segundos) indica que nadie está procesando la cola. */
    public const ATASCADA_S = 300;

    protected $signature = 'tareas:estado';

    protected $description = 'Estado de la cola de tareas. Código de salida 1 si está atascada o hay tareas fallidas (para el monitoreo).';

    public function handle(TareaRepositorio $repo): int
    {
        if (! config('tareas.segundo_plano')) {
            $this->info('Cola apagada (TAREAS_SEGUNDO_PLANO=false): las tareas se ejecutan en línea.');

            return self::SUCCESS;
        }

        $r = $repo->resumen();
        $this->line("Pendientes: {$r['pendientes']}  En proceso: {$r['en_proceso']}  Fallidas: {$r['fallidas']}");
        $atascada = ($r['mas_antigua_s'] ?? 0) > self::ATASCADA_S;
        if ($atascada) {
            $this->error("Cola atascada: la pendiente más antigua espera hace {$r['mas_antigua_s']} s. ¿Está corriendo el Scheduler (schedule:work / cron) o tareas:procesar?");
        }
        if ($r['fallidas'] > 0) {
            $this->warn('Hay tareas fallidas: revisa la colección tareas (campo error).');
        }
        if (! $atascada && $r['fallidas'] === 0) {
            $this->info('Cola sana.');
        }

        return $atascada || $r['fallidas'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
