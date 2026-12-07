<?php

/*
| Mide el corrector integrado con el índice real (construido con `php artisan corrector:construir` sobre una copia).
| Uso: php scripts/bench_corrector_real.php
| Calidad: top-1 y top-3 sobre tests/fixtures/corrector_pares.tsv; consultas correctas alteradas; latencia p50/p95.
*/

use App\Support\Corrector\Corrector;
use App\Support\Corrector\IndiceCorrector;
use Illuminate\Contracts\Console\Kernel;

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$indice = new IndiceCorrector;
if (! $indice->existe()) {
    fwrite(STDERR, "Falta el índice: php artisan corrector:construir\n");
    exit(1);
}
$corrector = new Corrector($indice);

$pares = array_map(fn ($l) => preg_split('/\s+/', trim($l)), file(__DIR__.'/../tests/fixtures/corrector_pares.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES));
$top1 = $top3 = $aplicados = $aplicadosBien = 0;
$fallos = [];
foreach ($pares as [$error, $correcta]) {
    $c = $corrector->corregir($error);
    $sug = $c['cambios'][0]['sugerencias'] ?? [];
    $top1 += ($sug[0] ?? null) === $correcta ? 1 : 0;
    $top3 += in_array($correcta, array_slice($sug, 0, 3), true) ? 1 : 0;
    if ($c['cambios'] && $c['cambios'][0]['aplicado']) {
        $aplicados++;
        $aplicadosBien += $c['texto_corregido'] === $correcta ? 1 : 0;
    }
    if (($sug[0] ?? null) !== $correcta) {
        $fallos[] = "{$error} -> ".($sug[0] ?? '(sin sugerencia)')." (esperada {$correcta})";
    }
}
$n = count($pares);
printf("Pares: %d | top-1 %.1f%% | top-3 %.1f%% | reemplazos automáticos %d (%d correctos)\n", $n, 100 * $top1 / $n, 100 * $top3 / $n, $aplicados, $aplicadosBien);
echo "Fallos de top-1:\n  ".implode("\n  ", $fallos)."\n";

$consultas = array_slice(file(__DIR__.'/../tests/fixtures/consultas_busqueda.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), 0, -4);
$alteradas = [];
foreach ($consultas as $q) {
    $c = $corrector->corregir($q);
    if ($c['texto_corregido'] !== $q) {
        $alteradas[] = "{$q} -> {$c['texto_corregido']}";
    }
}
printf("Consultas correctas del catálogo: %d | alteradas: %d\n", count($consultas), count($alteradas));
foreach ($alteradas as $a) {
    echo "  {$a}\n";
}

// Latencia: de 1 a 6 palabras con 0, 1 y 2 errores, 5 repeticiones por frase.
$frases = [
    0 => ['cuerpo humano', 'derechos y deberes de los niños', 'sistema solar y los planetas', 'la célula', 'participación ciudadana en colombia', 'fracciones y números decimales'],
    1 => ['cuerpo umano', 'derechos y deveres de los niños', 'sistema solar y los plnetas', 'la selula', 'participación ciudadana en colonbia', 'fracsiones y números decimales'],
    2 => ['cuepro umano', 'dereschos y deveres de los ninos', 'sitema solar y los plnetas', 'la selula humana', 'participasion siudadana en colonbia', 'fracsiones y numerso desimales'],
];
foreach ($frases as $errores => $lista) {
    $ms = [];
    foreach ($lista as $f) {
        for ($i = 0; $i < 5; $i++) {
            $t = hrtime(true);
            $corrector->corregir($f);
            $ms[] = (hrtime(true) - $t) / 1e6;
        }
    }
    sort($ms);
    printf("Latencia con %d errores: p50 %.1f ms | p95 %.1f ms | máx %.1f ms\n", $errores, $ms[(int) (count($ms) * 0.5)], $ms[(int) (count($ms) * 0.95)], end($ms));
}
