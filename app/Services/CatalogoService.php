<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\BusquedaRepositorio;
use App\Repositories\ConsultasRepositorio;
use App\Repositories\ContenidoRepositorio;
use App\Repositories\MultimediaRepositorio;
use App\Support\Fragmento;
use Carbon\Carbon;
use finfo;
use Illuminate\Support\Facades\Log;
use MongoDB\Driver\Exception\Exception;

/** Consulta pública del catálogo: búsqueda por tipo, totales para paginar y lectura de un contenido. */
class CatalogoService
{
    public const TIPOS = ['contenido', 'imagenes', 'videos', 'metafactos'];

    private const POR_PAGINA = 10;

    // Fusión por rangos (RRF) de la búsqueda semántica: cuántos literales y vecinos entran y cuánto pesa el significado.
    private const LITERALES_EN_FUSION = 50;

    private const SEMANTICOS_EN_FUSION = 20;

    private const PESO_SEMANTICO = 1;

    private const K_FUSION = 60;

    public function __construct(
        private ContenidoRepositorio $contenido,
        private MultimediaRepositorio $multimedia,
        private BusquedaRepositorio $busquedas,
        private BuscadorSemantico $semantico,
        private ConsultasRepositorio $consultas,
    ) {}

    /**
     * Resultados de la página pedida. Un texto vacío no busca nada. Si hay sesión, la búsqueda queda en su historial.
     *
     * @return array<int, object>
     */
    public function buscar(string $tipo, string $texto, int $pagina, string $asignatura, string $grado, ?string $idUsuario): array
    {
        if ($texto === '') {
            return [];
        }

        $resultado = match ($tipo) {
            'contenido' => $this->aligerar($this->buscarContenido($texto, $pagina, $asignatura, $grado), $texto),
            'imagenes' => $this->buscarImagenes($texto, $pagina),
            'videos' => $this->buscarVideos($texto, $pagina, $asignatura, $grado),
            default => $this->multimedia->mentefactosPorTema($texto, 10 * ($pagina - 1), 10),
        };
        $this->registrar($tipo, $texto, $pagina, $idUsuario, count($resultado));

        return $resultado;
    }

    /**
     * Cuántas páginas hay para el texto y el tipo (`contenido` o `videos`).
     *
     * @return array{paginas_consulta: int, pagina_actual: int, numero_registros: int}
     */
    public function total(string $tipo, string $texto, int $pagina, string $asignatura, string $grado): array
    {
        $registros = 0;
        if ($texto !== '') {
            $registros = $tipo === 'videos'
                ? $this->multimedia->contarVideos($texto, $asignatura, $grado)
                : $this->totalContenido($texto, $asignatura, $grado);
        }

        return [
            'paginas_consulta' => (int) ceil($registros / self::POR_PAGINA),
            'pagina_actual' => $pagina,
            'numero_registros' => $registros,
        ];
    }

    /**
     * Imagen de un contenido del índice, decodificada de su data URI. null si no hay o no es una imagen conocida.
     *
     * @return array{bytes: string, mime: string}|null
     */
    public function imagen(int $id): ?array
    {
        $uri = (string) ($this->contenido->imagenesDe([$id])[$id] ?? '');
        if (! preg_match('#^data:[^;,]*;base64,(.+)$#s', $uri, $m)) {
            return null;
        }

        $bytes = base64_decode($m[1], true);
        $mime = $bytes === false ? false : (new finfo(FILEINFO_MIME_TYPE))->buffer($bytes);

        return in_array($mime, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true) ? ['bytes' => $bytes, 'mime' => $mime] : null;
    }

    /** @return array<int, object> mentefactos de la asignatura */
    public function mentefactos(string $asignatura): array
    {
        return $this->multimedia->mentefactosDeAsignatura($asignatura);
    }

    /**
     * Documento de contenido por su número; `N` = asignatura, `T` = módulo transversal.
     *
     * @return array<int, object>
     */
    public function documento(string $tipo, int $id): array
    {
        $this->registrarConsulta($tipo, $id);

        return $this->contenido->documentoPorNumero($tipo === 'N' ? 'asignatura' : 'modulo', $id);
    }

    // ---- Contenido ----

    /**
     * Con la búsqueda moderna encendida, cada resultado lleva un fragmento resaltado (`parrafo`, HTML ya escapado) y deja de
     * llevar el texto completo del contenido (era ~1 MB de respuesta por página de 10).
     *
     * @param  array<int, object>  $resultados
     * @return array<int, object>
     */
    private function aligerar(array $resultados, string $texto): array
    {
        if (! config('busqueda.moderna')) {
            return $resultados;
        }

        foreach ($resultados as $resultado) {
            $c = $resultado->contenido_busqueda;
            $resultado->parrafo = Fragmento::de((string) ($c->contenido_texto ?? ''), $texto);
            unset($c->contenido_texto, $c->contenido_texto_sin_tilde);
            // La imagen (data URI de hasta cientos de KB) sale como URL: el navegador la pide aparte, la guarda en caché y solo si la muestra.
            $c->imagen = ($c->imagen ?? '') === '' ? '' : '/api/v1/busqueda/imagen/'.$c->id;
        }

        return $resultados;
    }

    /** Resultados por relevancia (índice de texto), o null si no se puede o no hay nada: entonces responde el camino de siempre. */
    private function buscarModerno(string $texto, int $desde, string $asignatura, string $grado): ?array
    {
        if (! config('busqueda.moderna')) {
            return null;
        }

        try {
            $resultados = $this->contenido->porRelevancia($texto, $asignatura, $grado, $desde, self::POR_PAGINA);
            if ($resultados === [] && $this->contenido->contarPorRelevancia($texto, $asignatura, $grado) > 0) {
                return []; // página vacía de un resultado que sí existe (p. ej. más allá de la última)
            }
        } catch (Exception) {
            return null; // falta el índice de texto (mongo:indices): se usa el camino anterior
        }

        return $resultados === [] ? null : $resultados;
    }

    /**
     * Con BUSQUEDA_SEMANTICA se mezclan los literales y los vecinos por significado (fusión por rangos, con el mismo peso):
     * en las pruebas reales el 80 % de las consultas por significado acertaba solo con el modelo y apenas el 32 % con las palabras.
     * La lista mezclada va primero; después siguen los literales que no entraron en ella.
     */
    private function buscarContenido(string $texto, int $pagina, string $asignatura, string $grado): array
    {
        if (! config('ia.semantica') || ($f = $this->fusion($texto, $asignatura, $grado)) === null) {
            return $this->buscarContenidoLexico($texto, $pagina, $asignatura, $grado);
        }

        $desde = ($pagina - 1) * self::POR_PAGINA;
        $resultados = array_slice($f['lista'], $desde, self::POR_PAGINA);

        if (count($resultados) < self::POR_PAGINA) {
            $saltar = $f['literales'] + max(0, $desde - count($f['lista']));
            $mas = $this->literalesDesde($texto, $asignatura, $grado, $saltar, self::POR_PAGINA - count($resultados));
            $resultados = array_merge($resultados, array_values(array_filter($mas, fn ($r) => ! in_array((int) $r->contenido_busqueda->id, $f['ids'], true))));
        }

        return $resultados;
    }

    /**
     * Lista mezclada de los primeros literales y los vecinos por significado, o null si no aplica (modelo caído, sin modelo ni
     * vectores, o ningún vecino sobre el umbral): entonces la búsqueda responde como con la bandera apagada.
     *
     * @return array{lista: array<int, object>, ids: array<int, int>, literales: int}|null
     */
    private function fusion(string $texto, string $asignatura, string $grado): ?array
    {
        try {
            $vecinos = $this->semantico->buscar($texto, self::SEMANTICOS_EN_FUSION, (float) config('ia.semantica_umbral'));
            $literales = $this->literalesDesde($texto, $asignatura, $grado, 0, self::LITERALES_EN_FUSION);
            $idsLiterales = $this->idsDe($literales);
            $extras = $vecinos === [] ? [] : $this->contenido->porIds(array_values(array_diff(array_column($vecinos, 'id'), $idsLiterales)), $asignatura, $grado);
        } catch (ErrorDeNegocio|Exception $e) {
            Log::notice('Búsqueda semántica no disponible: '.$e->getMessage());

            return null;
        }

        if ($vecinos === [] || ($literales === [] && $extras === [])) {
            return null;
        }

        $porId = [];
        $puntaje = [];
        foreach ($literales as $i => $r) {
            $id = (int) $r->contenido_busqueda->id;
            $porId[$id] = $r;
            $puntaje[$id] = 1 / (self::K_FUSION + $i + 1);
        }
        foreach ($extras as $r) {
            $porId[(int) $r->contenido_busqueda->id] = $r;
        }
        foreach ($vecinos as $i => $v) {
            if (isset($porId[$v['id']])) {
                $puntaje[$v['id']] = ($puntaje[$v['id']] ?? 0) + self::PESO_SEMANTICO / (self::K_FUSION + $i + 1);
            }
        }

        $ids = array_keys($puntaje);
        usort($ids, fn (int $a, int $b) => [$puntaje[$b], $a] <=> [$puntaje[$a], $b]);

        return ['lista' => array_map(fn (int $id) => $porId[$id], $ids), 'ids' => $ids, 'literales' => count($literales)];
    }

    /**
     * Resultados literales desde una posición cualquiera (las páginas del camino de siempre son de 10 en 10).
     *
     * @return array<int, object>
     */
    private function literalesDesde(string $texto, string $asignatura, string $grado, int $saltar, int $limite): array
    {
        // Con la búsqueda moderna se pide todo el tramo de una vez (cinco páginas seguidas cuestan el triple).
        if (config('busqueda.moderna')) {
            try {
                $moderno = $this->contenido->porRelevancia($texto, $asignatura, $grado, $saltar, $limite);
                if ($moderno !== []) {
                    return $moderno;
                }
            } catch (Exception) {
                // sin índice de texto: camino anterior
            }
        }

        $primera = intdiv($saltar, self::POR_PAGINA) + 1;
        $ultima = intdiv($saltar + $limite - 1, self::POR_PAGINA) + 1;
        $todos = [];

        for ($p = $primera; $p <= $ultima; $p++) {
            $pagina = $this->buscarContenidoLexico($texto, $p, $asignatura, $grado);
            array_push($todos, ...$pagina);
            if (count($pagina) < self::POR_PAGINA) {
                break;
            }
        }

        return array_slice($todos, $saltar - ($primera - 1) * self::POR_PAGINA, $limite);
    }

    /**
     * @param  array<int, object>  $resultados
     * @return array<int, int>
     */
    private function idsDe(array $resultados): array
    {
        return array_map(fn ($r) => (int) $r->contenido_busqueda->id, $resultados);
    }

    private function buscarContenidoLexico(string $texto, int $pagina, string $asignatura, string $grado): array
    {
        $desde = ($pagina - 1) * self::POR_PAGINA;

        if (($moderno = $this->buscarModerno($texto, $desde, $asignatura, $grado)) !== null) {
            return $moderno; // `parrafo` lo arma aligerar()
        }
        $tope = $desde + self::POR_PAGINA;

        $porTitulo = $this->contenido->porTitulo($texto, $asignatura, $grado, $tope);
        $ids = array_map(fn ($r) => $r->contenido_busqueda->id, $porTitulo);
        $porTexto = count($porTitulo) < $tope
            ? $this->contenido->porTexto($texto, $asignatura, $grado, $ids, $tope - count($porTitulo))
            : [];

        $resultados = array_merge($porTitulo, $porTexto);

        if (count($resultados) >= 3) {
            $resultados = array_slice($resultados, $desde, self::POR_PAGINA);
            foreach ($resultados as $resultado) {
                $resultado->parrafo = $this->parrafoCon($resultado->contenido_busqueda->contenido_texto ?? '', $texto);
            }

            return $resultados;
        }

        return $this->buscarPorPalabras($texto, $desde, $asignatura, $grado);
    }

    /** Primer párrafo que contiene la palabra; si ninguno, el texto completo. */
    private function parrafoCon(string $contenido, string $palabra): string
    {
        foreach (preg_split('/\n\s*\n/', $contenido) ?: [] as $parrafo) {
            if (str_contains($parrafo, $palabra)) {
                return $parrafo;
            }
        }

        return $contenido;
    }

    /** Conectores y palabras sin significado propio (artículos, preposiciones, conjunciones, pronombres): no cuentan para el porcentaje de coincidencia (aparecen en casi todos los textos). */
private const VACIAS = ['ademas', 'algun', 'alguna', 'algunas', 'algunos', 'ante', 'aquel', 'aquella', 'aquellas', 'aquello', 'aquellos', 'asi', 'aun', 'aunque', 'bajo', 'cada', 'como', 'con', 'contra', 'cual', 'cuales', 'cuando', 'cuanta', 'cuantas', 'cuanto', 'cuantos', 'cuya', 'cuyas', 'cuyo', 'cuyos', 'del', 'desde', 'donde', 'durante', 'ellas', 'ello', 'ellos', 'entonces', 'entre', 'era', 'eran', 'esa', 'esas', 'ese', 'eso', 'esos', 'esta', 'estaba', 'estan', 'estar', 'estas', 'este', 'esto', 'estos', 'excepto', 'fue', 'fueron', 'haber', 'hace', 'hacia', 'han', 'hasta', 'hay', 'incluso', 'las', 'les', 'los', 'luego', 'mas', 'mediante', 'menos', 'mientras', 'mis', 'misma', 'mismas', 'mismo', 'mismos', 'muy', 'ningun', 'ninguna', 'nos', 'nosotros', 'nuestra', 'nuestras', 'nuestro', 'nuestros', 'otra', 'otras', 'otro', 'otros', 'para', 'pero', 'por', 'porque', 'pues', 'que', 'quien', 'quienes', 'salvo', 'segun', 'ser', 'sera', 'sin', 'sino', 'sobre', 'solamente', 'solo', 'son', 'sus', 'tambien', 'tampoco', 'tan', 'tanta', 'tantas', 'tanto', 'tantos', 'toda', 'todas', 'todo', 'todos', 'tras', 'tus', 'una', 'unas', 'uno', 'unos', 'usted', 'vosotros'];

    /** @return array<int, string> palabras de 3 o más letras que no son vacías */
    private function palabras(string $texto): array
    {
        return array_values(array_filter(
            explode(' ', $texto),
            fn ($p) => mb_strlen($p) >= 3 && ! in_array($this->sinAcentos($p), self::VACIAS, true),
        ));
    }

    /** Raíz aproximada para que el plural encuentre el singular y al revés (colores → color, primarios → primario). */
    private function raiz(string $palabra): string
    {
        $largo = mb_strlen($palabra);
        if ($largo > 6 && str_ends_with($palabra, 'es')) {
            return mb_substr($palabra, 0, -2);
        }

        return $largo > 4 && str_ends_with($palabra, 's') ? mb_substr($palabra, 0, -1) : $palabra;
    }

    /** Minúsculas y sin acentos, para que «celula» encuentre «célula». */
    private function sinAcentos(string $texto): string
    {
        return strtr(mb_strtolower($texto), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']);
    }

    /** Cuántas de las palabras aparecen en el texto (sin acentos; la palabra puede ser el inicio de otra: propiedad → propiedades). */
    private function coincidencias(array $palabras, string $contenido): int
    {
        $contenido = $this->sinAcentos($contenido);
        $n = 0;
        foreach ($palabras as $palabra) {
            if (preg_match('/(?<![\p{L}\p{N}])'.preg_quote($this->raiz($this->sinAcentos($palabra)), '/').'/u', $contenido)) {
                $n++;
            }
        }

        return $n;
    }

    /** Un contenido sirve si tiene más del 60 % de las palabras buscadas. */
    private function suficientes(int $encontradas, int $total): bool
    {
        return $total > 0 && $encontradas / $total > 0.6;
    }

    /** Búsqueda de respaldo cuando casi nada coincide literal: contenidos con más del 60 % de las palabras. */
    private function buscarPorPalabras(string $texto, int $desde, string $asignatura, string $grado): array
    {
        $palabras = $this->palabras($texto);
        $resultados = [];

        foreach ($this->contenido->candidatosPorPalabras($asignatura, $grado) as $candidato) {
            $n = $this->coincidencias($palabras, $candidato->contenido_busqueda->contenido_texto ?? '');
            if ($this->suficientes($n, count($palabras))) {
                $candidato->palabras_encontradas = $n;
                $candidato->palabras_en_titulo = $this->coincidencias($palabras, (string) ($candidato->contenido_busqueda->titulo ?? ''));
                $resultados[] = $candidato;
            }
        }

        usort($resultados, fn ($a, $b) => [$b->palabras_en_titulo, $b->palabras_encontradas] <=> [$a->palabras_en_titulo, $a->palabras_encontradas]);
        $resultados = array_slice($resultados, $desde, self::POR_PAGINA);

        foreach ($resultados as $resultado) {
            $parrafos = preg_split('/\n\s*\n/', $resultado->contenido_busqueda->contenido_texto ?? '') ?: [''];
            $resultado->parrafo = count($parrafos) === 1 ? $parrafos[0] : $parrafos[1];
        }

        // La imagen se excluyó del recorrido completo; se recupera solo de los resultados finales.
        $ids = array_map(fn ($r) => $r->contenido_busqueda->id, $resultados);
        if ($ids) {
            $imagenes = $this->contenido->imagenesDe($ids);
            foreach ($resultados as $resultado) {
                $resultado->contenido_busqueda->imagen = $imagenes[$resultado->contenido_busqueda->id] ?? null;
            }
        }

        return $resultados;
    }

    private function totalContenido(string $texto, string $asignatura, string $grado): int
    {
        $lexico = $this->totalContenidoLexico($texto, $asignatura, $grado);
        if (! config('ia.semantica') || ($f = $this->fusion($texto, $asignatura, $grado)) === null) {
            return $lexico;
        }

        // Los literales más los vecinos por significado que no eran literales.
        return $lexico + count($f['lista']) - $f['literales'];
    }

    private function totalContenidoLexico(string $texto, string $asignatura, string $grado): int
    {
        if (config('busqueda.moderna')) {
            try {
                if (($n = $this->contenido->contarPorRelevancia($texto, $asignatura, $grado)) > 0) {
                    return $n;
                }
            } catch (Exception) {
                // sin índice de texto: camino anterior
            }
        }

        $registros = $this->contenido->contarCoincidencias($texto, $asignatura, $grado);
        if ($registros >= 3) {
            return $registros;
        }

        $palabras = $this->palabras($texto);
        $registros = 0;
        foreach ($this->contenido->candidatosPorPalabras($asignatura, $grado) as $candidato) {
            if ($this->suficientes($this->coincidencias($palabras, $candidato->contenido_busqueda->contenido_texto ?? ''), count($palabras))) {
                $registros++;
            }
        }

        return $registros;
    }

    // ---- Imágenes, videos y mentefactos ----

    /** Imágenes: de a 5 por página, con el documento del que salen. */
    private function buscarImagenes(string $texto, int $pagina): array
    {
        $resultados = $this->contenido->porTema($texto, 5 * ($pagina - 1), 5);

        foreach ($resultados as $item) {
            $tipo = ($item->datos->tipo_contenido ?? '') === 'N' ? 'asignatura' : 'modulo';
            $documento = $this->contenido->documentoPorNumero($tipo, (int) ($item->datos->id_contenido ?? 0))[0] ?? null;
            $item->datos->cont_documento = $documento->cont_documento ?? null;
        }

        return $resultados;
    }

    private function buscarVideos(string $texto, int $pagina, string $asignatura, string $grado): array
    {
        $resultados = $this->multimedia->videos($texto, $asignatura, $grado, self::POR_PAGINA * ($pagina - 1), self::POR_PAGINA);

        foreach ($resultados as $item) {
            $video = $item->contenido_busqueda;
            $tipo = ($video->tipo_contenido ?? '') === 'asignatura' ? 'asignatura' : 'modulo';
            $documento = $this->contenido->documentoPorContenido($tipo, (int) ($video->id_contenido ?? 0));
            $video->id_original = $documento->id ?? null;
            $video->parrafo = $this->primerParrafoLargo($documento->cont_documento ?? '');
        }

        return $resultados;
    }

    /** Primer párrafo de más de 10 palabras que no sea una imagen incrustada. */
    private function primerParrafoLargo(string $html): string
    {
        if (trim($html) === '') {
            return 'No se encontró ningún párrafo largo.';
        }

        $dom = new \DOMDocument;
        libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="UTF-8">'.$html);
        libxml_clear_errors();

        foreach ($dom->getElementsByTagName('p') as $parrafo) {
            $texto = $parrafo->textContent;
            if (! str_contains($texto, 'data:image') && str_word_count($texto) > 10) {
                return $texto;
            }
        }

        return 'No se encontró ningún párrafo largo.';
    }

    // ---- Historial de búsquedas ----

    private function registrar(string $tipo, string $texto, int $pagina, ?string $idUsuario, int $resultados): void
    {
        $ahora = Carbon::now('America/Bogota')->locale('es');
        $datos = [
            'texto_busqueda' => $texto,
            'dia' => $ahora->isoFormat('dddd, D [de] MMMM [del] Y'),
            'fecha' => $ahora->format('Y-m-d'),
            'hora' => $ahora->format('H:i:s'),
        ];

        if ($pagina === 1 && $idUsuario) {
            $ruta = match ($tipo) {
                'contenido' => 'resultado-busqueda/'.$texto.'/contenido/1',
                'imagenes' => 'resultado-imagenes/'.$texto.'/imagenes',
                'videos' => 'resultado-videos/'.$texto.'/videos/1',
                default => 'resultado-metafactos/'.$texto.'/metafactos/1',
            };
            $this->busquedas->registrar($idUsuario, ['texto_busqueda' => $texto, 'ruta' => $ruta] + array_slice($datos, 1));
        }

        // El registro es una estadística: si falla, la búsqueda sigue.
        try {
            $this->busquedas->registrarGlobal($datos + ['tipo' => $tipo, 'resultados' => $resultados]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo registrar la búsqueda: '.$e->getMessage());
        }
    }

    /** Cuenta una consulta de contenido por asignatura y grado, sin guardar quién la hizo (estadísticas de uso). */
    private function registrarConsulta(string $tipo, int $id): void
    {
        try {
            $indice = $this->contenido->resumenIndice($tipo, $id);
            $this->consultas->registrar([
                'tipo' => $tipo,
                'id_contenido' => $id,
                'asignatura' => (string) ($indice->asignatura ?? ''),
                'grado' => (string) ($indice->grado ?? ''),
                'fecha' => Carbon::now('America/Bogota')->format('Y-m-d'),
            ]);
        } catch (\Throwable $e) {
            Log::warning('No se pudo registrar la consulta: '.$e->getMessage());
        }
    }
}
