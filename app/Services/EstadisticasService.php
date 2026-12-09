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

    private const DIAS = ['lunes', 'martes', 'miércoles', 'jueves', 'viernes', 'sábado', 'domingo'];

    /** Etiqueta de cada día en el mapa de calor (el viernes va en minúscula: así lo espera el gráfico). */
    private const ETIQUETAS_DIA = ['Lunes', 'Martes', 'Miércoles', 'Jueves', 'viernes', 'Sábado', 'Domingo'];

    private const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    private function calcularEstadisticas(): array
    {
        $coleccion = $this->conexion->coleccion('busquedas_globales');

        // historial de busqueda
        $agrupadas = $coleccion->aggregate([
            ['$group' => ['_id' => '$dia', 'fecha' => ['$first' => '$fecha'], 'cantidad' => ['$sum' => 1]]],
            ['$sort' => ['fecha' => 1]],
        ])->toArray();

        $p = $this->recorrerBusquedas();

        arsort($p['palabras']);
        $palabras = [];
        foreach (array_slice($p['palabras'], 0, 15, true) as $palabra => $veces) {
            $palabras[] = ['key' => (string) $palabra, 'count' => $veces];
        }

        return [
            'busquedas_agrupadas' => $agrupadas,
            'data_por_dia' => $p['semana'],
            'data_por_dmes' => $p['meses'],
            'palabras_mas_buscadas' => $palabras,
            'mapaCalor' => $this->armarMapaCalor($p['calor']),
        ];
    }

    /**
     * Una sola pasada, en streaming y con solo los campos necesarios (antes: toda la colección en memoria y ocho consultas más).
     * Los registros sin `dia`, `hora` o `texto_busqueda` solo dejan de contar en lo que les falta.
     *
     * @return array{semana: array<int, int>, meses: array<int, int>, palabras: array<string, int>, calor: array<int, array<int, int>>}
     */
    private function recorrerBusquedas(): array
    {
        $semana = array_fill(0, 7, 0);
        $meses = array_fill(0, 12, 0);
        $calor = array_fill(0, 7, array_fill(0, 24, 0));
        $palabras = [];

        $cursor = $this->conexion->coleccion('busquedas_globales')->find([], ['projection' => ['_id' => 0, 'dia' => 1, 'hora' => 1, 'texto_busqueda' => 1]]);
        foreach ($cursor as $b) {
            $dia = (string) ($b->dia ?? '');
            $nombre = explode(',', $dia)[0];
            $i = array_search($nombre, self::DIAS, true);
            if ($i !== false) {
                $semana[$i]++;
            }
            $m = array_search(explode(' ', $dia)[3] ?? '', self::MESES, true);
            if ($m !== false) {
                $meses[$m]++;
            }

            // El mapa de calor coincide por «contiene» (sin distinguir mayúsculas), como la consulta original.
            $h = (int) explode(':', (string) ($b->hora ?? ''))[0];
            if ($h >= 1 && $h <= 24) {
                foreach (self::DIAS as $d => $texto) {
                    if (mb_stripos($dia, $texto) !== false) {
                        $calor[$d][$h - 1]++;
                    }
                }
            }

            foreach (explode(' ', mb_strtolower(trim((string) ($b->texto_busqueda ?? '')), 'UTF-8')) as $w) {
                if (strlen($w) > 3 && preg_match('/^[A-Za-z]+$/', $w)) {
                    $palabras[$w] = ($palabras[$w] ?? 0) + 1;
                }
            }
        }

        return ['semana' => $semana, 'meses' => $meses, 'palabras' => $palabras, 'calor' => $calor];
    }

    public function mapaCalor(): array
    {
        return $this->armarMapaCalor($this->recorrerBusquedas()['calor']);
    }

    /** @param  array<int, array<int, int>>  $calor  por día (lunes→domingo) y hora (1→24) */
    private function armarMapaCalor(array $calor): array
    {
        $mapa = [];
        foreach (self::ETIQUETAS_DIA as $d => $etiqueta) {
            for ($h = 1; $h <= 24; $h++) {
                $mapa[] = ['hour' => ($h <= 12 ? $h.' AM' : ($h - 12).' PM'), 'weekday' => $etiqueta, 'value' => $calor[$d][$h - 1]];
            }
        }

        return $mapa;
    }
}
