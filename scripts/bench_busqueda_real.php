<?php

use App\Services\CatalogoService;
use Illuminate\Contracts\Console\Kernel;

/**
 * Mide la búsqueda real del catálogo sobre una COPIA (nunca ped_biblioteca).
 *
 *   MONGO_DATABASE=ped_biblioteca_copia_test php scripts/bench_busqueda_real.php <etiqueta> [moderna]
 *
 * Guarda storage/app/bench/<etiqueta>.json: por consulta, ids de resultados en orden, bytes de la respuesta y ms.
 */
require __DIR__.'/../vendor/autoload.php';

$base = getenv('MONGO_DATABASE') ?: '';
if (! str_ends_with($base, '_copia_test') && ! str_ends_with($base, '_test')) {
    fwrite(STDERR, "Se niega a correr: MONGO_DATABASE debe terminar en _copia_test o _test (ahora: '{$base}').\n");
    exit(1);
}

$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
if (($argv[2] ?? '') === 'moderna') {
    config(['busqueda.moderna' => true]);
}
if (config('mongo.database') !== $base) {
    fwrite(STDERR, 'La aplicación no usa la base indicada ('.config('mongo.database').").\n");
    exit(1);
}

$catalogo = $app->make(CatalogoService::class);
$etiqueta = $argv[1] ?? 'base';
$consultas = array_values(array_filter(array_map('trim', file(__DIR__.'/../tests/fixtures/consultas_busqueda.txt'))));
$salida = [];
$tiempos = [];
$sinResultados = 0;

foreach ($consultas as $texto) {
    $mejor = INF;
    for ($i = 0; $i < 3; $i++) {
        $a = hrtime(true);
        $r = $catalogo->buscar('contenido', $texto, 1, 'no', 'no', null);
        $mejor = min($mejor, (hrtime(true) - $a) / 1e6);
    }
    $ids = array_map(fn ($x) => $x->contenido_busqueda->id, $r);
    $bytes = strlen(json_encode($r));
    $sinResultados += $ids === [] ? 1 : 0;
    $tiempos[] = $mejor;
    $salida[$texto] = ['ids' => $ids, 'bytes' => $bytes, 'ms' => round($mejor, 1)];
}

sort($tiempos);
$resumen = [
    'consultas' => count($consultas),
    'p50_ms' => round($tiempos[intdiv(count($tiempos), 2)], 1),
    'p95_ms' => round($tiempos[(int) floor(count($tiempos) * 0.95)], 1),
    'sin_resultados' => $sinResultados,
    'bytes_medio' => (int) (array_sum(array_column($salida, 'bytes')) / max(1, count($salida))),
];

@mkdir(storage_path('app/bench'), 0775, true);
file_put_contents(storage_path("app/bench/{$etiqueta}.json"), json_encode(['resumen' => $resumen, 'consultas' => $salida], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
echo json_encode($resumen, JSON_PRETTY_PRINT), PHP_EOL;
