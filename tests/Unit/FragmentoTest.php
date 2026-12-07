<?php

namespace Tests\Unit;

use App\Support\Fragmento;
use PHPUnit\Framework\TestCase;

class FragmentoTest extends TestCase
{
    public function test_recorta_alrededor_del_termino_y_lo_resalta(): void
    {
        $texto = str_repeat('Relleno inicial sin importancia. ', 20).'La mitosis divide la célula en dos. '.str_repeat('Relleno final sin importancia. ', 20);

        $f = Fragmento::de($texto, 'mitosis', 120);

        $this->assertStringContainsString('<mark>mitosis</mark>', $f);
        $this->assertLessThanOrEqual(120 + 30, mb_strlen(strip_tags($f)) + 10); // ventana ≈ largo (+ puntos suspensivos)
        $this->assertStringStartsWith('…', $f);
        $this->assertStringEndsWith('…', $f);
    }

    public function test_la_coincidencia_ignora_tildes_y_mayusculas_y_resalta_la_palabra_original(): void
    {
        $this->assertStringContainsString('<mark>Célula</mark>', Fragmento::de('Una Célula eucariota.', 'celula'));
        $this->assertStringContainsString('<mark>CÉLULA</mark>', Fragmento::de('LA CÉLULA', 'célula'));
    }

    public function test_resalta_otras_flexiones_del_termino(): void
    {
        $f = Fragmento::de('Las plantas producen oxígeno y la planta crece.', 'planta');

        $this->assertStringContainsString('<mark>plantas</mark>', $f);
        $this->assertStringContainsString('<mark>planta</mark>', $f);
    }

    public function test_el_html_del_texto_sale_escapado_y_solo_mark_es_etiqueta(): void
    {
        $f = Fragmento::de('Mira <script>alert(1)</script> la mitosis <img src=x onerror=alert(1)> & más', 'mitosis');

        $this->assertStringNotContainsString('<script', $f);
        $this->assertStringNotContainsString('<img', $f);
        $this->assertStringContainsString('&lt;script&gt;', $f);
        $this->assertStringContainsString('&amp;', $f);
        $this->assertSame(['<mark>', '</mark>'], array_values(array_unique(array_merge(...[array_filter(preg_split('/(<\/?mark>)/', $f, -1, PREG_SPLIT_DELIM_CAPTURE), fn ($x) => str_starts_with($x, '<'))]))));
    }

    public function test_un_termino_con_caracteres_de_regex_no_rompe(): void
    {
        $this->assertSame('a (b) c', Fragmento::de('a (b) c', '(b'));
        $this->assertIsString(Fragmento::de('texto', '[a-'));
    }

    public function test_sin_coincidencia_devuelve_el_comienzo_del_texto(): void
    {
        $f = Fragmento::de(str_repeat('palabra ', 100), 'inexistente', 50);

        $this->assertStringNotContainsString('<mark>', $f);
        $this->assertStringStartsWith('palabra', $f);
        $this->assertStringEndsWith('…', $f);
    }

    public function test_vacio(): void
    {
        $this->assertSame('', Fragmento::de('', 'x'));
        $this->assertSame('hola', Fragmento::de('hola', ''));
    }
}
