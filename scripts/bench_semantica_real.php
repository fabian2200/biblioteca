<?php

/*
| Evalúa la búsqueda por significado sobre una COPIA con vectores (php artisan busqueda:vectorizar) y Ollama con el modelo de embeddings.
| Uso: MONGO_DATABASE=ped_biblioteca_copia_test IA_MODELO_EMBEDDINGS=bge-m3 php scripts/bench_semantica_real.php [umbral]
| Mide: acierto en los 10 primeros (recall@10) de tests/fixtures/consultas_semanticas.tsv con y sin la bandera, latencia de la
| consulta (vector sin caché y con caché) y que las consultas léxicas de consultas_busqueda.txt conserven sus resultados.
*/

use App\Repositories\VectoresRepositorio;
use App\Services\CatalogoService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$base = (string) config('mongo.database');
if (! str_ends_with($base, '_copia_test') && ! str_ends_with($base, '_test')) {
    fwrite(STDERR, "Se niega a medir sobre '{$base}': solo bases _copia_test o _test.\n");
    exit(1);
}
if ((string) config('ia.modelo_embeddings') === '') {
    fwrite(STDERR, "Define IA_MODELO_EMBEDDINGS (por ejemplo bge-m3).\n");
    exit(1);
}

if (isset($argv[1])) {
    config(['ia.semantica_umbral' => (float) $argv[1]]);
}
config(['busqueda.moderna' => true]);
$catalogo = $app->make(CatalogoService::class);

$ids = fn (array $r) => array_map(fn ($x) => (int) $x->contenido_busqueda->id, $r);
$percentil = function (array $v, float $p) {
    sort($v);

    return $v[(int) floor((count($v) - 1) * $p)];
};

$pares = array_map(fn ($l) => explode('|', trim($l)), file(__DIR__.'/../tests/fixtures/consultas_semanticas.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
$aciertoLexico = $aciertoHibrido = 0;
$sinCache = $conCache = [];
$detalle = [];

foreach ($pares as [$consulta, $esperado]) {
    config(['ia.semantica' => false]);
    $lex = $ids($catalogo->buscar('contenido', $consulta, 1, 'no', 'no', null));
    config(['ia.semantica' => true]);
    Cache::flush();
    $t = hrtime(true);
    $hib = $ids($catalogo->buscar('contenido', $consulta, 1, 'no', 'no', null));
    $sinCache[] = (hrtime(true) - $t) / 1e6;
    $t = hrtime(true);
    $catalogo->buscar('contenido', $consulta, 1, 'no', 'no', null);
    $conCache[] = (hrtime(true) - $t) / 1e6;

    $aciertoLexico += in_array((int) $esperado, $lex, true) ? 1 : 0;
    $aciertoHibrido += in_array((int) $esperado, $hib, true) ? 1 : 0;
    $detalle[] = sprintf('%-52s esperado %-4s léxico %-5s híbrido %s (%d/%d resultados)', $consulta, $esperado, in_array((int) $esperado, $lex, true) ? 'sí' : 'no', in_array((int) $esperado, $hib, true) ? 'sí' : 'NO', count($lex), count($hib));
}
$n = count($pares);
echo implode("\n", $detalle)."\n\n";
printf("Consultas por significado: %d | umbral %.2f\n", $n, (float) config('ia.semantica_umbral'));
printf("recall@10 léxico (moderna): %.1f%% | híbrido: %.1f%% (%+.1f puntos)\n", 100 * $aciertoLexico / $n, 100 * $aciertoHibrido / $n, 100 * ($aciertoHibrido - $aciertoLexico) / $n);
printf("Latencia híbrida con vector sin caché: p50 %.0f ms | p95 %.0f ms | con caché: p50 %.0f ms | p95 %.0f ms\n", $percentil($sinCache, 0.5), $percentil($sinCache, 0.95), $percentil($conCache, 0.5), $percentil($conCache, 0.95));

// Consultas de siempre (palabras exactas): la fusión reordena, así que se mide cuánto de lo mejor de antes sigue arriba.
$perdidos = [];
$tres = $enTres = $cambia = 0;
foreach (array_slice(file(__DIR__.'/../tests/fixtures/consultas_busqueda.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), 0, -4) as $q) {
    config(['ia.semantica' => false]);
    $lex = $ids($catalogo->buscar('contenido', $q, 1, 'no', 'no', null));
    config(['ia.semantica' => true]);
    $hib = $ids($catalogo->buscar('contenido', $q, 1, 'no', 'no', null));
    foreach (array_slice($lex, 0, 3) as $id) {
        $tres++;
        $enTres += in_array($id, $hib, true) ? 1 : 0;
    }
    if (($lex[0] ?? null) !== null && ! in_array($lex[0], $hib, true)) {
        $perdidos[] = $q;
    }
    $cambia += $lex === $hib ? 0 : 1;
}
printf('Consultas de siempre: %d con el orden cambiado | los 3 mejores literales siguen en la página 1: %.1f%% | el primero literal sale de la página 1 en %d consultas %s
', $cambia, 100 * $enTres / max(1, $tres), count($perdidos), $perdidos ? '('.implode(', ', $perdidos).')' : '');

// Tamaño y tiempo de recorrer todos los vectores.
$t = hrtime(true);
$total = iterator_count($app->make(VectoresRepositorio::class)->todos((string) config('ia.modelo_embeddings')));
printf("Vectores en la copia: %d (cargarlos de Mongo: %.0f ms)\n", $total, (hrtime(true) - $t) / 1e6);
