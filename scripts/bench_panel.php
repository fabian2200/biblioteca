<?php

/*
| Mide EstadisticasService::estadisticas() (panel del administrador) con registros sembrados en una base de PRUEBA (se limpian al terminar).
| Uso: MONGO_DATABASE=ped_biblioteca_test php scripts/bench_panel.php [registros=50000]
*/

use App\Mongo\Conexion;
use App\Services\EstadisticasService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$base = (string) config('mongo.database');
if (! str_ends_with($base, '_test')) {
    fwrite(STDERR, "Se niega a medir sobre '{$base}': solo bases _test.\n");
    exit(1);
}

$n = (int) ($argv[1] ?? 50000);
$col = $app->make(Conexion::class)->coleccion('busquedas_globales');
$col->deleteMany([]);

$dias = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];
$meses = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];
$palabras = ['celula', 'fotosintesis', 'volcan', 'fracciones', 'dinosaurio', 'planeta', 'verbo', 'sustantivo', 'atomo', 'rio'];
$lote = [];
for ($i = 0; $i < $n; $i++) {
    $d = $i % 28 + 1;
    $lote[] = [
        'texto_busqueda' => $palabras[$i % 10].' '.$palabras[($i * 7) % 10].($i % 97),
        'dia' => $dias[$i % 7].', '.$d.' de '.$meses[$i % 12].' del 2026',
        'fecha' => sprintf('2026-%02d-%02d', $i % 12 + 1, $d),
        'hora' => sprintf('%02d:%02d:00', $i % 24 + 1 > 24 ? 24 : $i % 24 + 1, $i % 60),
    ];
    if (count($lote) === 5000) {
        $col->insertMany($lote);
        $lote = [];
    }
}
if ($lote) {
    $col->insertMany($lote);
}
$col->createIndex(['fecha' => 1]);

$servicio = $app->make(EstadisticasService::class);
$t0 = hrtime(true);
$tiempos = [];
for ($i = 0; $i < 5; $i++) {
    Cache::flush();
    $t = hrtime(true);
    $servicio->estadisticas();
    $tiempos[] = (hrtime(true) - $t) / 1e6;
}
sort($tiempos);
printf("%d registros: estadisticas() sin caché mediana %.0f ms, máx %.0f ms, memoria pico %.1f MB\n", $n, $tiempos[2], end($tiempos), memory_get_peak_usage(true) / 1048576);
$col->deleteMany([]);
