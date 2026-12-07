<?php

namespace Tests\Unit;

use App\Exceptions\ErrorDeNegocio;
use App\Support\Ia\OllamaProveedor;
use App\Support\Ia\ProveedorFalso;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class OllamaProveedorTest extends TestCase
{
    private function proveedor(string $embeddings = 'bge-m3'): OllamaProveedor
    {
        return new OllamaProveedor('http://ollama.interno:11434', 'qwen3.5:4b', $embeddings, 5);
    }

    private function mensajes(): array
    {
        return [['role' => 'user', 'content' => 'Hola']];
    }

    public function test_chat_envia_el_cuerpo_esperado_y_devuelve_el_contenido(): void
    {
        Http::fake(['*/api/chat' => Http::response(['message' => ['role' => 'assistant', 'content' => '<p>Hola</p>'], 'done' => true])]);

        $this->assertSame('<p>Hola</p>', $this->proveedor()->chat($this->mensajes()));

        Http::assertSent(function (Request $r) {
            return $r->url() === 'http://ollama.interno:11434/api/chat'
                && $r['model'] === 'qwen3.5:4b' && $r['stream'] === false && $r['think'] === false
                && $r['options']['temperature'] === 0.1 && $r['messages'][0]['content'] === 'Hola';
        });
    }

    public function test_chat_en_flujo_une_lineas_partidas_entre_lecturas(): void
    {
        $lineas = [];
        foreach (['El ', 'sistema ', 'solar ', 'tiene ', 'ocho ', 'planetas con órbitas elípticas alrededor del Sol'] as $t) {
            $lineas[] = json_encode(['message' => ['content' => $t], 'done' => false], JSON_UNESCAPED_UNICODE);
        }
        $lineas[] = json_encode(['message' => ['content' => ''], 'done' => true]);
        Http::fake(['*/api/chat' => Http::response(implode("\n", $lineas)."\n")]);

        $texto = implode('', iterator_to_array($this->proveedor()->chatEnFlujo($this->mensajes()), false));

        $this->assertSame('El sistema solar tiene ocho planetas con órbitas elípticas alrededor del Sol', $texto);
        Http::assertSent(fn (Request $r) => $r['stream'] === true && $r['think'] === false);
    }

    public function test_embeber_envia_el_lote_y_devuelve_un_vector_por_texto(): void
    {
        Http::fake(['*/api/embed' => Http::response(['embeddings' => [[0.1, 0.2], [0.3, 0.4]]])]);

        $v = $this->proveedor()->embeber(['uno', 'dos']);

        $this->assertSame([[0.1, 0.2], [0.3, 0.4]], $v);
        Http::assertSent(fn (Request $r) => $r['model'] === 'bge-m3' && $r['input'] === ['uno', 'dos']);
    }

    public function test_embeber_sin_modelo_configurado_o_con_respuesta_incompleta_da_503(): void
    {
        Http::fake(['*/api/embed' => Http::response(['embeddings' => [[0.1]]])]);

        foreach ([fn () => $this->proveedor('')->embeber(['a']), fn () => $this->proveedor()->embeber(['a', 'b'])] as $caso) {
            try {
                $caso();
                $this->fail('Debía lanzar ErrorDeNegocio');
            } catch (ErrorDeNegocio $e) {
                $this->assertSame(503, $e->estado);
            }
        }
    }

    public function test_los_fallos_dan_503_sin_filtrar_la_url_ni_el_cuerpo(): void
    {
        $casos = [
            'modelo inexistente' => Http::response(['error' => 'model "x" not found en http://ollama.interno:11434'], 404),
            'json invalido' => Http::response('no es json', 200),
            'sin contenido' => Http::response(['otro' => 1], 200),
            'conexion caida' => fn () => throw new ConnectionException('cURL error 7: http://ollama.interno:11434'),
        ];

        foreach ($casos as $nombre => $respuesta) {
            Http::fake(['*/api/chat' => $respuesta]);
            try {
                $this->proveedor()->chat($this->mensajes());
                $this->fail("{$nombre}: debía lanzar ErrorDeNegocio");
            } catch (ErrorDeNegocio $e) {
                $this->assertSame(503, $e->estado, $nombre);
                $this->assertStringNotContainsString('ollama', $e->getMessage(), $nombre);
                $this->assertStringNotContainsString('11434', $e->getMessage(), $nombre);
            }
        }
    }

    public function test_error_dentro_del_flujo_se_convierte_en_503(): void
    {
        Http::fake(['*/api/chat' => Http::response(json_encode(['message' => ['content' => 'a']])."\n".json_encode(['error' => 'se cayó'])."\n")]);

        $this->expectException(ErrorDeNegocio::class);
        iterator_to_array($this->proveedor()->chatEnFlujo($this->mensajes()));
    }

    public function test_el_proveedor_falso_es_determinista_y_acerca_textos_con_palabras_comunes(): void
    {
        $f = new ProveedorFalso;
        [$a, $b, $c] = $f->embeber(['La fotosíntesis de las plantas', 'las PLANTAS y la fotosintesis', 'Derechos de los niños']);

        $coseno = fn ($x, $y) => array_sum(array_map(fn ($p, $q) => $p * $q, $x, $y)) / (sqrt(array_sum(array_map(fn ($p) => $p * $p, $x))) * sqrt(array_sum(array_map(fn ($p) => $p * $p, $y))));
        $this->assertGreaterThan(0.8, $coseno($a, $b));
        $this->assertLessThan(0.5, $coseno($a, $c));
        $this->assertSame($a, $f->embeber(['La fotosíntesis de las plantas'])[0]);
    }
}
