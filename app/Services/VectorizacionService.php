<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\ContenidoRepositorio;
use App\Repositories\VectoresRepositorio;
use App\Support\Ia\ProveedorIa;
use App\Support\Ia\Vectores;

/** Calcula los vectores de significado de los contenidos (solo los nuevos o cambiados) y retira los de contenidos borrados. */
class VectorizacionService
{
    private const LOTE = 32;

    private const LARGO_TEXTO = 1000;

    public function __construct(
        private ContenidoRepositorio $contenido,
        private VectoresRepositorio $vectores,
        private ProveedorIa $ia,
    ) {}

    /**
     * @param  ?callable  $alAvanzar  se llama tras cada lote guardado (para mostrar progreso)
     * @return array{hechos: int, retirados: int}
     *
     * @throws ErrorDeNegocio si el proveedor de IA no responde
     */
    public function vectorizar(?callable $alAvanzar = null): array
    {
        $modelo = (string) config('ia.modelo_embeddings');
        $guardado = $this->vectores->estado();
        $existentes = [];
        $pendientes = [];
        $hechos = 0;

        foreach ($this->contenido->paraVectorizar() as $doc) {
            $id = (int) $doc->id;
            $existentes[$id] = true;
            $texto = trim(($doc->titulo ?? '')."\n".mb_substr((string) ($doc->contenido_texto ?? ''), 0, self::LARGO_TEXTO));
            $hash = md5($modelo.'|'.$texto);

            $alDia = isset($guardado[$id]) && $guardado[$id]['modelo'] === $modelo && $guardado[$id]['hash'] === $hash;
            if ($texto === '' || $alDia) {
                continue;
            }
            $pendientes[] = ['id' => $id, 'texto' => $texto, 'hash' => $hash];
            if (count($pendientes) === self::LOTE) {
                $hechos += $this->guardarLote($pendientes, $modelo);
                $pendientes = [];
                if ($alAvanzar) {
                    $alAvanzar();
                }
            }
        }
        $hechos += $this->guardarLote($pendientes, $modelo);

        $huerfanos = array_values(array_diff(array_keys($guardado), array_keys($existentes)));
        $this->vectores->quitar($huerfanos);

        return ['hechos' => $hechos, 'retirados' => count($huerfanos)];
    }

    /**
     * @param  array<int, array{id: int, texto: string, hash: string}>  $pendientes
     * @return int cuántos guardó
     */
    private function guardarLote(array $pendientes, string $modelo): int
    {
        if ($pendientes === []) {
            return 0;
        }

        $v = $this->ia->embeber(array_column($pendientes, 'texto'));
        foreach ($pendientes as $i => $p) {
            $this->vectores->guardar($p['id'], $modelo, $p['hash'], Vectores::empaquetar($v[$i]));
        }

        return count($pendientes);
    }
}
