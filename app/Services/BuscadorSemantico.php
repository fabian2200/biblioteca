<?php

namespace App\Services;

use App\Exceptions\ErrorDeNegocio;
use App\Repositories\VectoresRepositorio;
use App\Support\Ia\ProveedorIa;
use App\Support\Ia\Vectores;
use Illuminate\Support\Facades\Cache;

/** Búsqueda por significado: coseno entre el vector de la consulta y el de cada contenido (≈ miles: basta recorrerlos). */
class BuscadorSemantico
{
    public function __construct(private VectoresRepositorio $vectores, private ProveedorIa $ia) {}

    /** @return array<int, array{id: int, puntaje: float}> los más cercanos, de mayor a menor puntaje (empate: menor id) */
    public function buscar(string $consulta, int $k = 10, float $umbral = 0.0): array
    {
        $modelo = (string) config('ia.modelo_embeddings');
        if ($modelo === '') {
            throw new ErrorDeNegocio(503, 'La búsqueda por significado no está configurada.');
        }

        $q = $this->vectorDeConsulta($consulta, $modelo);
        $puntajes = [];
        foreach ($this->vectores->todos($modelo) as $id => $paquete) {
            $p = Vectores::punto($q, Vectores::desempaquetar($paquete));
            if ($p >= $umbral) {
                $puntajes[] = ['id' => $id, 'puntaje' => $p];
            }
        }

        usort($puntajes, fn (array $a, array $b) => [$b['puntaje'], $a['id']] <=> [$a['puntaje'], $b['id']]);

        return array_slice($puntajes, 0, $k);
    }

    /** @return array<int, float> */
    private function vectorDeConsulta(string $consulta, string $modelo): array
    {
        $normal = preg_replace('/\s+/u', ' ', trim(strtr(mb_strtolower($consulta), ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ü' => 'u']))) ?? '';

        // Se guarda ya empaquetado y normalizado: el mismo texto no vuelve a pasar por el modelo durante una hora.
        $paquete = Cache::remember('semantica:'.md5($modelo.'|'.$normal), 3600, fn () => Vectores::empaquetar($this->ia->embeber([$consulta])[0]));

        return Vectores::desempaquetar($paquete);
    }
}
