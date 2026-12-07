<?php

namespace Tests\Feature;

use App\Support\HtmlSeguro;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class ContenidoSaneadoTest extends TestCase
{
    use UsaMongoDePrueba;

    public function test_contenido_quita_scripts_y_manejadores_pero_conserva_el_formato(): void
    {
        $html = HtmlSeguro::contenido('<h2>Célula</h2><table><tr><td>1</td></tr></table><img src="data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==" alt="x" onerror="alert(1)"><script>alert(1)</script><a href="javascript:alert(1)">mal</a>');

        $this->assertStringContainsString('<h2>Célula</h2>', $html);
        $this->assertStringContainsString('<table>', $html);
        $this->assertStringContainsString('data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
    }

    public function test_contenido_solo_admite_iframes_https(): void
    {
        $this->assertStringContainsString('<iframe', HtmlSeguro::contenido('<iframe src="https://www.youtube.com/embed/abc"></iframe>'));
        $this->assertStringNotContainsString('malo.test', HtmlSeguro::contenido('<iframe src="http://malo.test/x"></iframe>'));
        $this->assertStringNotContainsString('javascript', HtmlSeguro::contenido('<iframe src="javascript:alert(1)"></iframe>'));
    }

    public function test_el_alta_y_la_edicion_guardan_el_contenido_saneado(): void
    {
        $u = MongoPrueba::sembrarUsuarios();
        $sesion = MongoPrueba::sesion($u['docente'] ?? $u['administrador'], isset($u['docente']) ? 'docente' : 'administrador');
        $datos = ['tipo_subida' => 'asignatura', 'tipo_contenido' => 'normal', 'asignatura' => 'BIOLOGÍA', 'grado' => '6', 'tema' => 'Célula',
            'contenido' => '<p>Hola</p><script>alert(1)</script><img src=x onerror=alert(1)>'];

        $this->withSession($sesion)->postJson('/api/v1/contenido', $datos)->assertSuccessful();

        $doc = MongoPrueba::base()->selectCollection('cont_documento')->findOne([]);
        $this->assertStringContainsString('<p>Hola</p>', $doc->cont_documento);
        $this->assertStringNotContainsString('script', $doc->cont_documento);
        $this->assertStringNotContainsString('onerror', $doc->cont_documento);
    }
}
