<?php

namespace App\Services;

use App\Mongo\Conexion;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/** Cifras del panel de administración (usuarios, búsquedas, apuntes) y estadísticas de uso. */
class EstadisticasService
{
    public function __construct(private Conexion $conexion) {}

    /** Las cifras del panel se recalculan como mucho cada TTL segundos (el panel no necesita tiempo real). */
    public const TTL = 300;

    public const CLAVE_DASHBOARD = 'estadisticas.dashboard';

    public const CLAVE_DETALLE = 'estadisticas.detalle';

    public const CLAVE_USO = 'estadisticas.uso.';

    public function dashboard(): array
    {
        return Cache::remember(self::CLAVE_DASHBOARD, self::TTL, fn () => $this->calcularDashboard());
    }

    public function estadisticas(): array
    {
        return Cache::remember(self::CLAVE_DETALLE, self::TTL, fn () => $this->calcularEstadisticas());
    }

    /**
     * Uso de la biblioteca en los últimos `$dias` días, sin datos de personas: búsquedas sin resultado y más frecuentes,
     * contenido más consultado y consultas por asignatura y grado. Todo por agregación en Mongo, con copia de 5 minutos.
     *
     * @return array{sin_resultado: list<array{texto: string, veces: int}>, mas_buscadas: list<array{texto: string, veces: int}>, mas_consultado: list<array{tipo: string, id: int, titulo: string, veces: int}>, por_curso: list<array{asignatura: string, grado: string, consultas: int}>, desde: string}
     */
    public function uso(int $dias = 30): array
    {
        return Cache::remember(self::CLAVE_USO.$dias, self::TTL, fn () => $this->calcularUso($dias));
    }

    private function calcularUso(int $dias): array
    {
        $desde = Carbon::now('America/Bogota')->subDays($dias)->format('Y-m-d');
        $limite = 15;

        $busquedas = fn (array $extra) => array_map(
            fn ($g) => ['texto' => (string) $g->_id, 'veces' => (int) $g->veces],
            $this->conexion->coleccion('busquedas_globales')->aggregate([
                ['$match' => ['fecha' => ['$gte' => $desde]] + $extra],
                ['$group' => ['_id' => ['$toLower' => ['$trim' => ['input' => ['$ifNull' => ['$texto_busqueda', '']]]]], 'veces' => ['$sum' => 1]]],
                ['$match' => ['_id' => ['$ne' => '']]],
                ['$sort' => ['veces' => -1, '_id' => 1]],
                ['$limit' => $limite],
            ])->toArray()
        );

        $consultas = $this->conexion->coleccion('consultas_contenido');
        $indice = $this->conexion->coleccion('contenido_busqueda');

        $masConsultado = [];
        foreach ($consultas->aggregate([
            ['$match' => ['fecha' => ['$gte' => $desde]]],
            ['$group' => ['_id' => ['tipo' => '$tipo', 'id' => '$id_contenido'], 'veces' => ['$sum' => 1]]],
            ['$sort' => ['veces' => -1, '_id.id' => 1]],
            ['$limit' => $limite],
        ])->toArray() as $g) {
            $doc = $indice->findOne(['tipo_contenido' => $g->_id->tipo, 'id_contenido' => $g->_id->id], ['projection' => ['titulo' => 1]]);
            $masConsultado[] = ['tipo' => (string) $g->_id->tipo, 'id' => (int) $g->_id->id, 'titulo' => (string) ($doc->titulo ?? ''), 'veces' => (int) $g->veces];
        }

        $porCurso = array_map(
            fn ($g) => ['asignatura' => (string) $g->_id->asignatura, 'grado' => (string) $g->_id->grado, 'consultas' => (int) $g->consultas],
            $consultas->aggregate([
                ['$match' => ['fecha' => ['$gte' => $desde]]],
                ['$group' => ['_id' => ['asignatura' => '$asignatura', 'grado' => '$grado'], 'consultas' => ['$sum' => 1]]],
                ['$sort' => ['consultas' => -1, '_id.asignatura' => 1, '_id.grado' => 1]],
                ['$limit' => $limite],
            ])->toArray()
        );

        return [
            'sin_resultado' => $busquedas(['resultados' => 0]),
            'mas_buscadas' => $busquedas([]),
            'mas_consultado' => $masConsultado,
            'por_curso' => $porCurso,
            'desde' => $desde,
        ];
    }

    private function calcularDashboard(): array
    {

        $collectionUsuarios = $this->conexion->coleccion('usuarios');
        $collectionBusquedas = $this->conexion->coleccion('busquedas_globales');
        $collectionApuntes = $this->conexion->coleccion('apuntes');

        $estudiantes = $collectionUsuarios->countDocuments(
            [
                'tipo_registro' => 'estudiante',
            ]
        );

        $docentes = $collectionUsuarios->countDocuments(
            [
                'tipo_registro' => 'docente',
            ]
        );

        $totalBusquedas = $collectionBusquedas->countDocuments();

        $busquedas_agrupadas = $collectionBusquedas->aggregate([
            [
                '$group' => [
                    '_id' => '$dia',
                    'fecha' => ['$first' => '$fecha'],
                    'cantidad' => ['$sum' => 1],
                ],
            ],
            [
                '$sort' => [
                    'fecha' => 1,
                ],
            ],
        ])->toArray();

        $labels = [];
        $data = [];

        if (count($busquedas_agrupadas) < 15) {
            foreach ($busquedas_agrupadas as $b) {
                $labels[] = $b->fecha;
                $data[] = $b->cantidad;
            }
        } else {
            $i = 1;
            foreach ($busquedas_agrupadas as $b) {
                if ($i > count($busquedas_agrupadas) - 15) {
                    $labels[] = $b->fecha;
                    $data[] = $b->cantidad;
                }
                $i++;
            }
        }

        $diasSemana = [0, 0, 0, 0, 0, 0, 0];

        // El día de la semana sale de los grupos por día (ya calculados), sin leer cada búsqueda.
        foreach ($busquedas_agrupadas as $b) {
            $variable = explode(',', (string) $b->_id)[0];
            switch ($variable) {
                case 'lunes':
                    $diasSemana[0] += $b->cantidad;
                    break;
                case 'martes':
                    $diasSemana[1] += $b->cantidad;
                    break;
                case 'miércoles':
                    $diasSemana[2] += $b->cantidad;
                    break;
                case 'jueves':
                    $diasSemana[3] += $b->cantidad;
                    break;
                case 'viernes':
                    $diasSemana[4] += $b->cantidad;
                    break;
                case 'sábado':
                    $diasSemana[5] += $b->cantidad;
                    break;
                case 'domingo':
                    $diasSemana[6] += $b->cantidad;
                    break;
            }
        }

        $apuntes = $collectionApuntes->countDocuments();

        $datos = [
            'numero_estudiantes' => $estudiantes,
            'numero_docentes' => $docentes,
            'numero_busquedas' => $totalBusquedas,
            'numero_apuntes' => $apuntes,
            'labels' => $labels,
            'dataG' => $data,
            'data_por_dia' => $diasSemana,
        ];

        return $datos;
    }

    private function calcularEstadisticas(): array
    {

        $collectionBusquedas = $this->conexion->coleccion('busquedas_globales');

        $busquedas = $collectionBusquedas->find()->toArray();

        // historial de busqueda
        $busquedas_agrupadas = $collectionBusquedas->aggregate([
            [
                '$group' => [
                    '_id' => '$dia',
                    'fecha' => ['$first' => '$fecha'],
                    'cantidad' => ['$sum' => 1],
                ],
            ],
            [
                '$sort' => [
                    'fecha' => 1,
                ],
            ],
        ])->toArray();

        // busquedas por mes y por dia de la semana
        $diasSemana = [0, 0, 0, 0, 0, 0, 0];
        $busquedasMeses = [0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0];

        foreach ($busquedas as $b) {
            $variable = explode(',', $b->dia)[0];
            $variablemes = explode(' ', $b->dia)[3];
            switch ($variable) {
                case 'lunes':
                    $diasSemana[0] += 1;
                    break;
                case 'martes':
                    $diasSemana[1] += 1;
                    break;
                case 'miércoles':
                    $diasSemana[2] += 1;
                    break;
                case 'jueves':
                    $diasSemana[3] += 1;
                    break;
                case 'viernes':
                    $diasSemana[4] += 1;
                    break;
                case 'sábado':
                    $diasSemana[5] += 1;
                    break;
                case 'domingo':
                    $diasSemana[6] += 1;
                    break;
            }

            switch ($variablemes) {
                case 'enero':
                    $busquedasMeses[0] += 1;
                    break;
                case 'febrero':
                    $busquedasMeses[1] += 1;
                    break;
                case 'marzo':
                    $busquedasMeses[2] += 1;
                    break;
                case 'abril':
                    $busquedasMeses[3] += 1;
                    break;
                case 'mayo':
                    $busquedasMeses[4] += 1;
                    break;
                case 'junio':
                    $busquedasMeses[5] += 1;
                    break;
                case 'julio':
                    $busquedasMeses[6] += 1;
                    break;
                case 'agosto':
                    $busquedasMeses[7] += 1;
                    break;
                case 'septiembre':
                    $busquedasMeses[8] += 1;
                    break;
                case 'octubre':
                    $busquedasMeses[9] += 1;
                    break;
                case 'noviembre':
                    $busquedasMeses[10] += 1;
                    break;
                case 'diciembre':
                    $busquedasMeses[11] += 1;
                    break;
            }
        }

        // palabras mas buscadas
        $textoCompleto = '';

        foreach ($busquedas as $documento) {
            $texto = $documento['texto_busqueda'];
            $textoCompleto .= $texto.' ';
        }

        $textoCompleto = mb_strtolower(trim($textoCompleto), 'UTF-8');

        $words = explode(' ', $textoCompleto);

        $filteredWords = array_filter($words, function ($word) {
            return strlen($word ?? '') > 3 && preg_match('/^[A-Za-z]+$/', $word);
        });

        $wordCounts = collect($filteredWords)->countBy()->toArray();
        arsort($wordCounts);

        $wordCountsArray = collect($wordCounts)->map(function ($value, $key) {
            return ['key' => $key, 'count' => $value];
        })->values()->take(15)->all();

        $datos = [
            'busquedas_agrupadas' => $busquedas_agrupadas,
            'data_por_dia' => $diasSemana,
            'data_por_dmes' => $busquedasMeses,
            'palabras_mas_buscadas' => $wordCountsArray,
            'mapaCalor' => $this->mapaCalor(),
        ];

        return $datos;
    }

    public function mapaCalor(): array
    {
        $collectionBusquedas = $this->conexion->coleccion('busquedas_globales');

        $datos = [];
        // lunes
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'lunes',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_lunes = $this->partir_por_horas('Lunes', $busquedas);
        $datos = array_merge($datos, $datos_lunes);

        // martes
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'martes',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_martes = $this->partir_por_horas('Martes', $busquedas);
        $datos = array_merge($datos, $datos_martes);

        // miercoles
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'miércoles',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_miercoles = $this->partir_por_horas('Miércoles', $busquedas);
        $datos = array_merge($datos, $datos_miercoles);

        // jueves
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'jueves',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_jueves = $this->partir_por_horas('Jueves', $busquedas);
        $datos = array_merge($datos, $datos_jueves);

        // viernes
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'viernes',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_viernes = $this->partir_por_horas('viernes', $busquedas);
        $datos = array_merge($datos, $datos_viernes);

        // sabado
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'sábado',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_sabado = $this->partir_por_horas('Sábado', $busquedas);
        $datos = array_merge($datos, $datos_sabado);

        // domingo
        $busquedas = $collectionBusquedas->find([
            'dia' => [
                '$regex' => 'domingo',
                '$options' => 'i',
            ],
        ])->toArray();

        $datos_domingo = $this->partir_por_horas('Domingo', $busquedas);
        $datos = array_merge($datos, $datos_domingo);

        return $datos;

    }

    public function partir_por_horas(string $dia, iterable $datos): array
    {

        $array = [];
        for ($i = 1; $i <= 12; $i++) {
            $array[] = ['hour' => $i.' AM', 'weekday' => $dia, 'value' => 0];
        }

        for ($i = 1; $i <= 12; $i++) {
            $array[] = ['hour' => $i.' PM', 'weekday' => $dia, 'value' => 0];
        }

        foreach ($datos as $key) {
            $hora = explode(':', $key->hora)[0];
            switch ($hora) {
                case '01':
                    $array[0]['value'] += 1;
                    break;
                case '02':
                    $array[1]['value'] += 1;
                    break;
                case '03':
                    $array[2]['value'] += 1;
                    break;
                case '04':
                    $array[3]['value'] += 1;
                    break;
                case '05':
                    $array[4]['value'] += 1;
                    break;
                case '06':
                    $array[5]['value'] += 1;
                    break;
                case '07':
                    $array[6]['value'] += 1;
                    break;
                case '08':
                    $array[7]['value'] += 1;
                    break;
                case '09':
                    $array[8]['value'] += 1;
                    break;
                case '10':
                    $array[9]['value'] += 1;
                    break;
                case '11':
                    $array[10]['value'] += 1;
                    break;
                case '12':
                    $array[11]['value'] += 1;
                    break;
                case '13':
                    $array[12]['value'] += 1;
                    break;
                case '14':
                    $array[13]['value'] += 1;
                    break;
                case '15':
                    $array[14]['value'] += 1;
                    break;
                case '16':
                    $array[15]['value'] += 1;
                    break;
                case '17':
                    $array[16]['value'] += 1;
                    break;
                case '18':
                    $array[17]['value'] += 1;
                    break;
                case '19':
                    $array[18]['value'] += 1;
                    break;
                case '20':
                    $array[19]['value'] += 1;
                    break;
                case '21':
                    $array[20]['value'] += 1;
                    break;
                case '22':
                    $array[21]['value'] += 1;
                    break;
                case '23':
                    $array[22]['value'] += 1;
                    break;
                case '24':
                    $array[23]['value'] += 1;
                    break;
            }
        }

        return $array;
    }
}
