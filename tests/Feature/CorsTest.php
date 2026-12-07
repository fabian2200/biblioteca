<?php

namespace Tests\Feature;

use Tests\TestCase;

class CorsTest extends TestCase
{
    private function preflight(string $origen)
    {
        return $this->call('OPTIONS', '/api/v1/sesion', [], [], [], [
            'HTTP_ORIGIN' => $origen,
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'POST',
        ]);
    }

    public function test_cors_solo_permite_los_origenes_configurados(): void
    {
        config(['cors.allowed_origins' => ['http://127.0.0.1:8000']]);

        // Con un único origen permitido, el servidor siempre anuncia ese origen: el navegador bloquea a los demás.
        $this->assertNotContains($this->preflight('http://evil.test')->headers->get('Access-Control-Allow-Origin'), ['http://evil.test', '*']);
        $this->assertSame('http://127.0.0.1:8000', $this->preflight('http://127.0.0.1:8000')->headers->get('Access-Control-Allow-Origin'));
    }

    public function test_por_defecto_no_se_permite_cualquier_origen(): void
    {
        $this->assertNotContains('*', config('cors.allowed_origins'));
    }
}
