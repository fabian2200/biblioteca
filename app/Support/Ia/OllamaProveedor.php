<?php

namespace App\Support\Ia;

use App\Exceptions\ErrorDeNegocio;
use Generator;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Throwable;

class OllamaProveedor implements ProveedorIa
{
    private const NO_DISPONIBLE = 'El asistente no está disponible en este momento.';

    public function __construct(
        private string $url,
        private string $modeloChat,
        private string $modeloEmbeddings,
        private int $timeout = 60,
    ) {}

    public function chat(array $mensajes, array $opciones = []): string
    {
        $r = $this->enviar('/api/chat', $this->cuerpoChat($mensajes, $opciones, false));
        $texto = $r->json('message.content');

        return is_string($texto) ? $texto : throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
    }

    public function chatEnFlujo(array $mensajes, array $opciones = []): Generator
    {
        $r = $this->enviar('/api/chat', $this->cuerpoChat($mensajes, $opciones, true), true);
        $cuerpo = $r->toPsrResponse()->getBody();
        $pendiente = '';

        try {
            while (! $cuerpo->eof()) {
                $pendiente .= $cuerpo->read(256);
                while (($i = strpos($pendiente, "\n")) !== false) {
                    $linea = trim(substr($pendiente, 0, $i));
                    $pendiente = substr($pendiente, $i + 1);
                    yield from $this->trozos($linea);
                }
            }
            yield from $this->trozos(trim($pendiente));
        } catch (ErrorDeNegocio $e) {
            throw $e;
        } catch (Throwable) {
            throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
        }
    }

    public function embeber(array $textos): array
    {
        if ($this->modeloEmbeddings === '') {
            throw new ErrorDeNegocio(503, 'La búsqueda por significado no está configurada.');
        }

        $r = $this->enviar('/api/embed', ['model' => $this->modeloEmbeddings, 'input' => array_values($textos)]);
        $vectores = $r->json('embeddings');

        if (! is_array($vectores) || count($vectores) !== count($textos)) {
            throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
        }

        return array_map(fn ($v) => array_map('floatval', (array) $v), array_values($vectores));
    }

    /** @return Generator<int, string> */
    private function trozos(string $linea): Generator
    {
        if ($linea === '') {
            return;
        }
        $json = json_decode($linea, true);
        if (! is_array($json) || isset($json['error'])) {
            throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
        }
        $texto = $json['message']['content'] ?? '';
        if (is_string($texto) && $texto !== '') {
            yield $texto;
        }
    }

    /**
     * @param  array<int, array{role: string, content: string}>  $mensajes
     * @param  array<string, mixed>  $opciones
     * @return array<string, mixed>
     */
    private function cuerpoChat(array $mensajes, array $opciones, bool $flujo): array
    {
        return [
            'model' => $this->modeloChat,
            'messages' => $mensajes,
            'stream' => $flujo,
            'think' => false, // qwen3.5 razona por defecto: tarda más y devuelve el razonamiento
            'options' => ['temperature' => $opciones['temperature'] ?? 0.1],
        ];
    }

    /** @param array<string, mixed> $cuerpo */
    private function enviar(string $ruta, array $cuerpo, bool $flujo = false): Response
    {
        try {
            /** @var PendingRequest $http */
            $http = Http::timeout($this->timeout)->connectTimeout(5)->acceptJson();
            if ($flujo) {
                $http = $http->withOptions(['stream' => true]);
            }
            $r = $http->post($this->url.$ruta, $cuerpo);
        } catch (ConnectionException) {
            throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
        }

        // El mensaje nunca incluye la URL ni el cuerpo del error del proveedor.
        return $r->successful() ? $r : throw new ErrorDeNegocio(503, self::NO_DISPONIBLE);
    }
}
