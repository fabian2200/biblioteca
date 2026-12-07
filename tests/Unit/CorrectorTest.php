<?php

namespace Tests\Unit;

use App\Support\Corrector\Corrector;
use App\Support\Corrector\IndiceCorrector;
use PHPUnit\Framework\TestCase;

class CorrectorTest extends TestCase
{
    private string $ruta;

    protected function setUp(): void
    {
        $this->ruta = sys_get_temp_dir().DIRECTORY_SEPARATOR.'corrector_'.bin2hex(random_bytes(4)).'.sqlite';
    }

    protected function tearDown(): void
    {
        @unlink($this->ruta);
        @unlink($this->ruta.'.b');
    }

    /** @param array<string, int> $palabras */
    private function corrector(array $palabras, string $sufijo = ''): Corrector
    {
        $indice = new IndiceCorrector($this->ruta.$sufijo);
        $indice->construir($palabras);

        return new Corrector($indice);
    }

    /** @return array<int, array{0: string, 1: string}> */
    private function pares(): array
    {
        $pares = [];
        foreach (file(__DIR__.'/../fixtures/corrector_pares.tsv', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $linea) {
            $pares[] = preg_split('/\s+/', trim($linea));
        }

        return $pares;
    }

    /** @return array<int, string> las consultas correctas del catálogo (las 4 últimas del archivo son errores o basura a propósito) */
    private function consultasCorrectas(): array
    {
        return array_slice(file(__DIR__.'/../fixtures/consultas_busqueda.txt', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), 0, -4);
    }

    /** Vocabulario de laboratorio: los objetivos de los pares, palabras parecidas que los confunden y las consultas del catálogo. */
    private function vocabulario(): array
    {
        $v = [];
        foreach ($this->pares() as [, $correcta]) {
            $v[$correcta] = 1;
        }
        foreach (['sello', 'celda', 'derecho', 'número', 'numeral', 'planta', 'animal', 'tierra', 'humanos', 'valor', 'respetar', 'sonidos', 'sentido', 'cuerdas', 'solo', 'mezcla', 'resumen', 'tolerar', 'parafina', 'ejemplo'] as $p) {
            $v[$p] = 1;
        }
        foreach ($this->consultasCorrectas() as $consulta) {
            preg_match_all('/\p{L}{4,}/u', mb_strtolower($consulta), $m);
            foreach ($m[0] as $p) {
                $v[$p] = ($v[$p] ?? 0) + 3;
            }
        }

        return $v;
    }

    public function test_el_indice_normaliza_ignora_palabras_cortas_y_conoce_sin_tildes(): void
    {
        $indice = new IndiceCorrector($this->ruta);

        $this->assertSame(2, $indice->construir(['célula' => 5, 'celula' => 2, 'sol' => 9, 'ñandú' => 1]));
        $this->assertTrue($indice->conoce('celula'));
        $this->assertTrue($indice->conoce('nandu') === false); // la ñ no se confunde con la n
        $this->assertTrue($indice->conoce('ñandu'));
        $this->assertFalse($indice->conoce('sol'));
    }

    public function test_borrados_incluyen_la_palabra_y_sus_variantes_de_hasta_dos_letras(): void
    {
        $b = IndiceCorrector::borrados('casa');

        $this->assertContains('casa', $b);
        $this->assertContains('csa', $b);
        $this->assertContains('ca', $b);
        $this->assertNotContains('c', $b);
    }

    public function test_corrige_omision_duplicacion_transposicion_y_sustitucion(): void
    {
        $c = $this->corrector(['célula' => 4, 'mitosis' => 4, 'planeta' => 4, 'volcán' => 4]);

        $this->assertSame('célula', $c->corregir('selula')['texto_corregido']);      // sustitución
        $this->assertSame('mitosis', $c->corregir('mitosiss')['texto_corregido']);   // duplicación
        $this->assertSame('planeta', $c->corregir('plnaeta')['texto_corregido']);    // transposición
        $this->assertSame('volcán', $c->corregir('volcn')['texto_corregido']);       // omisión
    }

    public function test_deja_intactas_palabras_conocidas_cortas_con_digitos_y_nombres_propios(): void
    {
        $c = $this->corrector(['célula' => 4, 'planta' => 4, 'colombia' => 4]);

        foreach (['celula', 'CÉLULA', 'sol', 'grado9', 'la Selula', 'ADN', 'UNESCO'] as $texto) {
            $r = $c->corregir($texto);
            $this->assertSame($texto, $r['texto_corregido'], $texto);
        }
        // Con mayúscula al inicio de la frase sí se corrige y la conserva.
        $this->assertSame('Célula', $c->corregir('Selula')['texto_corregido']);
        $this->assertSame('Célula. Y la planta', $c->corregir('Selula. Y la planta')['texto_corregido']);
    }

    public function test_conserva_espacios_y_puntuacion(): void
    {
        $c = $this->corrector(['célula' => 4, 'planta' => 4]);

        $this->assertSame('¿la  célula,  y la planta?', $c->corregir('¿la  selula,  y la planta?')['texto_corregido']);
    }

    public function test_empate_no_reemplaza_y_devuelve_sugerencias_ordenadas(): void
    {
        $c = $this->corrector(['sello' => 1, 'suelo' => 1]);

        $r = $c->corregir('suello');

        $this->assertSame('suello', $r['texto_corregido']);
        $this->assertFalse($r['cambios'][0]['aplicado']);
        $this->assertSame(['sello', 'suelo'], $r['cambios'][0]['sugerencias']); // misma distancia y frecuencia: orden alfabético
    }

    public function test_la_frecuencia_desempata_cuando_es_claramente_mayor(): void
    {
        $c = $this->corrector(['sello' => 1, 'suelo' => 30]);

        $r = $c->corregir('suello');

        $this->assertSame('suelo', $r['texto_corregido']);
        $this->assertTrue($r['cambios'][0]['aplicado']);
    }

    public function test_palabras_cortas_solo_admiten_distancia_uno(): void
    {
        $c = $this->corrector(['planta' => 4, 'casas' => 4]);

        $this->assertSame('casas', $c->corregir('csaas')['texto_corregido']); // transposición: distancia 1, se corrige
        $this->assertSame('kasaz', $c->corregir('kasaz')['texto_corregido']); // 5 letras a distancia 2 de «casas»: no se toca
        $this->assertSame([], $c->corregir('kasaz')['cambios']);
    }

    public function test_distancia_dos_solo_se_aplica_si_la_palabra_es_del_catalogo(): void
    {
        $solo = $this->corrector(['esqueleto' => 1]);
        $catalogo = $this->corrector(['esqueleto' => 4], '.b');

        $a = $solo->corregir('eskeleto');
        $b = $catalogo->corregir('eskeleto');

        $this->assertFalse($a['cambios'][0]['aplicado']);
        $this->assertSame(['esqueleto'], $a['cambios'][0]['sugerencias']);
        $this->assertTrue($b['cambios'][0]['aplicado']);
    }

    public function test_texto_vacio_o_sin_palabras_no_falla(): void
    {
        $c = $this->corrector(['célula' => 4]);

        $this->assertSame(['texto_corregido' => '', 'cambios' => []], $c->corregir(''));
        $this->assertSame('¿¡ 12 !?', $c->corregir('¿¡ 12 !?')['texto_corregido']);
    }

    public function test_es_determinista(): void
    {
        $c = $this->corrector($this->vocabulario());
        $primera = $c->corregir('sellu selula suello planta');

        for ($i = 0; $i < 20; $i++) {
            $this->assertSame($primera, $c->corregir('sellu selula suello planta'));
        }
    }

    public function test_calidad_sobre_errores_tipicos_de_escolares(): void
    {
        $c = $this->corrector($this->vocabulario());
        $pares = $this->pares();
        $top1 = $top3 = 0;

        foreach ($pares as [$error, $correcta]) {
            $cambios = $c->corregir($error)['cambios'];
            $sugerencias = $cambios[0]['sugerencias'] ?? [];
            $top1 += ($sugerencias[0] ?? null) === $correcta ? 1 : 0;
            $top3 += in_array($correcta, array_slice($sugerencias, 0, 3), true) ? 1 : 0;
        }

        $n = count($pares);
        $this->assertGreaterThanOrEqual(100, $n);
        $this->assertGreaterThanOrEqual(0.70, $top1 / $n, "top-1 {$top1}/{$n}");
        $this->assertGreaterThanOrEqual(0.85, $top3 / $n, "top-3 {$top3}/{$n}");
    }

    public function test_ninguna_consulta_correcta_del_catalogo_se_altera(): void
    {
        $c = $this->corrector($this->vocabulario());

        foreach ($this->consultasCorrectas() as $consulta) {
            $r = $c->corregir($consulta);
            $this->assertSame($consulta, $r['texto_corregido'], $consulta);
            $this->assertSame([], array_filter($r['cambios'], fn ($x) => $x['aplicado']), $consulta);
        }
    }
}
