<?php

/*
| Mide EstadisticasService::uso() con registros sembrados en una base de PRUEBA (se limpian al terminar).
| Uso: MONGO_DATABASE=ped_biblioteca_test php scripts/bench_uso.php [registros=50000]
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
$conexion = $app->make(Conexion::class);
$busquedas = $conexion->coleccion('busquedas_globales');
$consultas = $conexion->coleccion('consultas_contenido');
$busquedas->deleteMany([]);
$consultas->deleteMany([]);

$palabras = ['celula', 'fotosintesis', 'volcan', 'fracciones', 'dinosaurio', 'planeta', 'verbo', 'sustantivo', 'atomo', 'rio'];
$lote = [];
$lote2 = [];
for ($i = 0; $i < $n; $i++) {
    $fecha = date('Y-m-d', time() - random_int(0, 29) * 86400);
    $lote[] = ['texto_busqueda' => $palabras[$i % 10].($i % 97), 'dia' => 'lunes', 'fecha' => $fecha, 'hora' => '10:00:00', 'tipo' => 'contenido', 'resultados' => $i % 5 === 0 ? 0 : 7];
    $lote2[] = ['tipo' => 'N', 'id_contenido' => $i % 2000, 'asignatura' => ['Ciencias', 'Matemáticas', 'Lenguaje'][$i % 3], 'grado' => (string) (1 + $i % 11), 'fecha' => $fecha];
    if (count($lote) === 5000) {
        $busquedas->insertMany($lote);
        $consultas->insertMany($lote2);
        $lote = $lote2 = [];
    }
}
$conexion->coleccion('busquedas_globales')->createIndex(['fecha' => 1]);
$consultas->createIndex(['fecha' => 1]);

$servicio = $app->make(EstadisticasService::class);
$tiempos = [];
for ($i = 0; $i < 5; $i++) {
    Cache::flush();
    $t = hrtime(true);
    $servicio->uso(30);
    $tiempos[] = (hrtime(true) - $t) / 1e6;
}
sort($tiempos);
printf("%d registros en cada colección: uso(30) sin caché mediana %.0f ms, máx %.0f ms\n", $n, $tiempos[2], end($tiempos));
$busquedas->deleteMany([]);
$consultas->deleteMany([]);
