<?php

namespace App\Services;

use App\Repositories\BusquedaRepositorio;
use App\Repositories\ContenidoRepositorio;
use App\Repositories\MultimediaRepositorio;
use App\Support\Fragmento;
use Carbon\Carbon;
use finfo;
use MongoDB\Driver\Exception\Exception;

/** Consulta pública del catálogo: búsqueda por tipo, totales para paginar y lectura de un contenido. */
class CatalogoService
{
    public const TIPOS = ['contenido', 'imagenes', 'videos', 'metafactos'];

    private const POR_PAGINA = 10;

    public function __construct(
        private ContenidoRepositorio $contenido,
        private MultimediaRepositorio $multimedia,
        private BusquedaRepositorio $busquedas,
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

        $this->registrar($tipo, $texto, $pagina, $idUsuario);

        return match ($tipo) {
            'contenido' => $this->aligerar($this->buscarContenido($texto, $pagina, $asignatura, $grado), $texto),
            'imagenes' => $this->buscarImagenes($texto, $pagina),
            'videos' => $this->buscarVideos($texto, $pagina, $asignatura, $grado),
            default => $this->multimedia->mentefactosPorTema($texto, 10 * ($pagina - 1), 10),
        };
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

    private function buscarContenido(string $texto, int $pagina, string $asignatura, string $grado): array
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

    /** @return array<int, string> palabras de 3 o más letras */
    private function palabras(string $texto): array
    {
        return array_values(array_filter(explode(' ', $texto), fn ($p) => mb_strlen($p) >= 3));
    }

    /** Cuántas de las palabras aparecen completas en el texto. */
    private function coincidencias(array $palabras, string $contenido): int
    {
        $n = 0;
        foreach ($palabras as $palabra) {
            if (preg_match('/\b'.preg_quote($palabra, '/').'\b/i', $contenido)) {
                $n++;
            }
        }

        return $n;
    }

    /** Búsqueda de respaldo cuando casi nada coincide literal: contenidos con más de la mitad de las palabras. */
    private function buscarPorPalabras(string $texto, int $desde, string $asignatura, string $grado): array
    {
        $palabras = $this->palabras($texto);
        $resultados = [];

        foreach ($this->contenido->candidatosPorPalabras($asignatura, $grado) as $candidato) {
            $n = $this->coincidencias($palabras, $candidato->contenido_busqueda->contenido_texto ?? '');
            if ($n > count($palabras) / 2) {
                $candidato->palabras_encontradas = $n;
                $resultados[] = $candidato;
            }
        }

        usort($resultados, fn ($a, $b) => $b->palabras_encontradas <=> $a->palabras_encontradas);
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
            if ($this->coincidencias($palabras, $candidato->contenido_busqueda->contenido_texto ?? '') > count($palabras) / 2) {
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

    private function registrar(string $tipo, string $texto, int $pagina, ?string $idUsuario): void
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

        $this->busquedas->registrarGlobal($datos);
    }
}
