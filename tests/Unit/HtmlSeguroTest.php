<?php

namespace Tests\Unit;

use App\Support\HtmlSeguro;
use Tests\TestCase;

class HtmlSeguroTest extends TestCase
{
    public function test_texto_quita_todo_el_html(): void
    {
        $this->assertSame('Ana', HtmlSeguro::texto('<b>Ana</b><script>alert(1)</script>'));
        $this->assertSame('Ana', HtmlSeguro::texto('<img src=x onerror=alert(1)>Ana'));
        $this->assertSame('Ana', HtmlSeguro::texto('  Ana  '));
    }

    public function test_texto_sin_etiquetas_no_se_altera(): void
    {
        $this->assertSame("Tom & Jerry's", HtmlSeguro::texto("Tom & Jerry's"));
        $this->assertSame('a < b y c > d', HtmlSeguro::texto('a < b y c > d') === 'a < b y c > d' ? 'a < b y c > d' : 'cambió');
        $this->assertSame("línea 1\nlínea 2", HtmlSeguro::texto("línea 1\nlínea 2"));
    }

    public function test_texto_conserva_los_saltos_de_linea_al_quitar_etiquetas(): void
    {
        $this->assertSame("hola\nmundo", HtmlSeguro::texto("<b>hola</b>\nmundo"));
    }

    public function test_enriquecido_quita_lo_peligroso(): void
    {
        $this->assertStringNotContainsString('onerror', HtmlSeguro::enriquecido('<img src=x onerror=alert(1)>'));
        $this->assertStringNotContainsString('<img', HtmlSeguro::enriquecido('<img src=x onerror=alert(1)>'));
        $this->assertStringNotContainsString('script', HtmlSeguro::enriquecido('<p>a</p><script>alert(1)</script>'));
        $this->assertStringNotContainsString('javascript:', HtmlSeguro::enriquecido('<a href="javascript:alert(1)">x</a>'));
        $this->assertStringNotContainsString('onclick', HtmlSeguro::enriquecido('<p onclick="x()">a</p>'));
        $this->assertStringNotContainsString('style', HtmlSeguro::enriquecido('<p style="background:url(javascript:x)">a</p>'));
    }

    public function test_enriquecido_conserva_el_formato_permitido(): void
    {
        $this->assertSame('<p>hola <strong>mundo</strong></p>', HtmlSeguro::enriquecido('<p>hola <strong>mundo</strong></p>'));
        $this->assertStringContainsString('<li>uno</li>', HtmlSeguro::enriquecido('<ul><li>uno</li></ul>'));
    }

    public function test_enriquecido_endurece_los_enlaces(): void
    {
        $html = HtmlSeguro::enriquecido('<a href="https://x.test/a">enlace</a>');

        $this->assertStringContainsString('href="https://x.test/a"', $html);
        $this->assertStringContainsString('target="_blank"', $html);
        $this->assertStringContainsString('noopener', $html);
    }
}
