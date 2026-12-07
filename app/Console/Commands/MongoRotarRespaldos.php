<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class MongoRotarRespaldos extends Command
{
    protected $signature = 'mongo:rotar-respaldos {--conservar=4 : Respaldos más recientes que se conservan por base} {--mensuales=1 : Además, el último de cada uno de los N meses anteriores} {--carpeta= : Carpeta de respaldos} {--dry-run : Solo muestra lo que borraría}';

    protected $description = 'Borra respaldos antiguos de storage/app/respaldos conservando los N últimos y uno por mes. Nunca borra el más reciente.';

    public function handle(): int
    {
        $carpeta = (string) ($this->option('carpeta') ?: storage_path('app/respaldos'));
        $conservar = max(1, (int) $this->option('conservar')); // el más reciente siempre se queda
        $mensuales = max(0, (int) $this->option('mensuales'));

        if (! is_dir($carpeta)) {
            $this->warn("No existe {$carpeta}; nada que rotar.");

            return self::SUCCESS;
        }

        // Solo carpetas con el patrón <base>-AAAAMMDD-HHMMSS: cualquier otra cosa no se toca.
        $porBase = [];
        foreach (File::directories($carpeta) as $ruta) {
            if (preg_match('/^(.+)-(\d{8})-(\d{6})$/', basename($ruta), $m)) {
                $porBase[$m[1]][] = ['ruta' => $ruta, 'nombre' => basename($ruta), 'mes' => substr($m[2], 0, 6)];
            }
        }

        $borradas = 0;
        foreach ($porBase as $respaldos) {
            usort($respaldos, fn ($a, $b) => strcmp($b['nombre'], $a['nombre'])); // más reciente primero
            $quedan = array_column(array_slice($respaldos, 0, $conservar), 'nombre');

            // El último de cada uno de los N meses anteriores al mes del más reciente.
            $mesActual = $respaldos[0]['mes'];
            $vistos = [];
            foreach (array_slice($respaldos, $conservar) as $r) {
                if ($r['mes'] !== $mesActual && ! isset($vistos[$r['mes']]) && count($vistos) < $mensuales) {
                    $vistos[$r['mes']] = true;
                    $quedan[] = $r['nombre'];
                }
            }

            foreach ($respaldos as $r) {
                if (in_array($r['nombre'], $quedan, true)) {
                    continue;
                }
                $this->line(($this->option('dry-run') ? 'Borraría ' : 'Borrando ').$r['nombre']);
                if (! $this->option('dry-run')) {
                    File::deleteDirectory($r['ruta']);
                }
                $borradas++;
            }
        }

        $this->info('Respaldos '.($this->option('dry-run') ? 'a borrar' : 'borrados').": {$borradas}");

        return self::SUCCESS;
    }
}
