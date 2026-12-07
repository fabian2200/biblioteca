<?php

/**
 * Mide la búsqueda del catálogo sobre una base SINTÉTICA `ped_biblioteca_perf` (nunca la real ni la de desarrollo).
 *
 *   php scripts/bench_busqueda.php sembrar [N=20000]   crea N documentos en contenido_busqueda
 *   php scripts/bench_busqueda.php medir               tiempos de cada consulta y plan (explain)
 *   php scripts/bench_busqueda.php indices             crea los índices propuestos y vuelve a medir
 *   php scripts/bench_busqueda.php quitar              borra los índices propuestos
 */
require __DIR__.'/../vendor/autoload.php';

use MongoDB\Client;

const BASE = 'ped_biblioteca_perf';
$uri = getenv('MONGO_URI') ?: 'mongodb://localhost:27017';
$col = (new Client($uri))->selectDatabase(BASE)->selectCollection('contenido_busqueda');
$orden = $argv[1] ?? 'medir';

function patron(string $t): string
{
    return preg_quote($t, '/');
}

function t(callable $f, int $veces = 5): array
{
    $ms = [];
    for ($i = 0; $i < $veces; $i++) {
        $a = hrtime(true);
        $r = $f();
        $ms[] = (hrtime(true) - $a) / 1e6;
    }
    sort($ms);

    return [round($ms[intdiv(count($ms), 2)], 1), $r];
}

if ($orden === 'sembrar') {
    $n = (int) ($argv[2] ?? 20000);
    $col->drop();
    $asig = ['BIOLOGÍA', 'MATEMÁTICAS', 'LENGUAJE', 'SOCIALES', 'QUÍMICA', 'FÍSICA', 'ARTES', 'INGLÉS'];
    $voc = explode(' ', 'célula núcleo mitosis división proceso energía planeta sistema solar número fracción suma resta verbo sujeto oración historia ciudad río montaña átomo molécula fuerza movimiento color forma música lectura escritura agua suelo clima población economía gobierno derechos deberes texto narración poema');
    mt_srand(7);
    $lote = [];
    for ($i = 1; $i <= $n; $i++) {
        $palabras = [];
        for ($k = 0; $k < 450; $k++) {
            $palabras[] = $voc[mt_rand(0, count($voc) - 1)];
        }
        $lote[] = [
            'id' => $i, 'id_contenido' => $i, 'tipo_contenido' => 'N', 'modulo' => 0,
            'titulo' => ucfirst($voc[mt_rand(0, count($voc) - 1)]).' '.$voc[mt_rand(0, count($voc) - 1)].' '.$i,
            'asignatura' => $asig[$i % 8], 'grado' => (string) (($i % 11) + 1),
            'contenido_texto' => ' '.implode(' ', $palabras).' ',
            'imagen' => str_repeat('A', 4000),
        ];
        if (count($lote) === 1000) {
            $col->insertMany($lote);
            $lote = [];
        }
    }
    if ($lote) {
        $col->insertMany($lote);
    }
    echo "Sembrados $n documentos en ".BASE.PHP_EOL;
    exit;
}

if ($orden === 'quitar') {
    foreach (['asig_grado', 'id', 'modulo'] as $n) {
        try {
            $col->dropIndex($n);
        } catch (Throwable) {
        }
    }
    echo "Índices propuestos quitados\n";
    exit;
}

if ($orden === 'indices') {
    $col->createIndex(['asignatura' => 1, 'grado' => 1], ['name' => 'asig_grado']);
    $col->createIndex(['id' => 1], ['name' => 'id']);
    echo "Índices creados\n";
}

$total = $col->countDocuments();
echo "Documentos: $total\n";
$palabra = 'mitosis';
$frase = $argv[2] ?? 'dinosaurio bosque tigre célula';
$palabras = array_values(array_filter(explode(' ', $frase), fn ($p) => mb_strlen($p) >= 3));

$coincidencias = function (array $palabras, string $texto): int {
    $n = 0;
    foreach ($palabras as $p) {
        if (preg_match('/\b'.preg_quote($p, '/').'\b/i', $texto)) {
            $n++;
        }
    }

    return $n;
};

[$ms] = t(fn () => $col->aggregate([['$match' => ['titulo' => ['$regex' => patron($palabra), '$options' => 'i'], '$and' => [['asignatura' => 'BIOLOGÍA'], ['grado' => '6']]]], ['$limit' => 5], ['$project' => ['_id' => 0, 'x' => '$$ROOT']]])->toArray());
echo "porTitulo (con filtros asignatura+grado): {$ms} ms\n";

[$ms] = t(fn () => $col->aggregate([['$match' => ['contenido_texto' => ['$regex' => ' '.patron($palabra).' ', '$options' => 'i'], 'id' => ['$nin' => []], '$and' => [['asignatura' => 'BIOLOGÍA']]]], ['$limit' => 5], ['$project' => ['_id' => 0, 'x' => '$$ROOT']]])->toArray());
echo "porTexto (asignatura): {$ms} ms\n";

[$ms] = t(fn () => $col->countDocuments(['$or' => [['titulo' => ['$regex' => patron($palabra), '$options' => 'i']], ['contenido_texto' => ['$regex' => ' '.patron($palabra).' ', '$options' => 'i']]]]));
echo "contarCoincidencias (sin filtro): {$ms} ms\n";

$viejo = function () use ($col, $palabras, $coincidencias) {
    $n = 0;
    foreach ($col->aggregate([['$match' => ['modulo' => ['$ne' => null]]], ['$project' => ['imagen' => 0]], ['$project' => ['_id' => 0, 'c' => '$$ROOT']]]) as $d) {
        if ($coincidencias($palabras, $d->c->contenido_texto ?? '') > count($palabras) / 2) {
            $n++;
        }
    }

    return $n;
};
[$ms, $nViejo] = t($viejo, 2);
echo "palabras: recorrido completo en PHP: {$ms} ms ($nViejo resultados)\n";

$alt = implode('|', array_map('patron', $palabras));
$suma = ['$sum' => array_map(fn ($p) => ['$cond' => [['$regexMatch' => ['input' => '$contenido_texto', 'regex' => patron($p), 'options' => 'i']], 1, 0]], $palabras)];
$nuevo = function () use ($col, $palabras, $coincidencias, $alt) {
    $n = 0;
    foreach ($col->aggregate([['$match' => ['modulo' => ['$ne' => null], 'contenido_texto' => ['$regex' => $alt, '$options' => 'i']]], ['$project' => ['imagen' => 0]], ['$project' => ['_id' => 0, 'c' => '$$ROOT']]]) as $d) {
        if ($coincidencias($palabras, $d->c->contenido_texto ?? '') > count($palabras) / 2) {
            $n++;
        }
    }

    return $n;
};
[$ms, $nNuevo] = t($nuevo, 2);
echo "palabras: con prefiltro \$regex en MongoDB: {$ms} ms ($nNuevo resultados)".($nViejo === $nNuevo ? ' = mismos' : ' ¡DIFIEREN!')."\n";

$plan = $col->aggregate([['$match' => ['titulo' => ['$regex' => 'mitosis', '$options' => 'i'], '$and' => [['asignatura' => 'BIOLOGÍA'], ['grado' => '6']]]], ['$limit' => 5]], ['explain' => true])->toArray();
$etapa = json_encode($plan[0] ?? $plan);
echo 'plan porTitulo: '.(str_contains($etapa, 'IXSCAN') ? 'IXSCAN' : 'COLLSCAN')."\n";

[$ms] = t(fn () => $col->findOne([], ['sort' => ['id' => -1], 'projection' => ['id' => 1]]));
echo "siguienteIdIndice (sort id desc): {$ms} ms\n";
