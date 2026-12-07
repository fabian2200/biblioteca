<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class SaludTest extends TestCase
{
    public function test_up_responde_200(): void
    {
        $this->get('/up')->assertOk();
    }

    public function test_salud_ok_con_mongo_vivo(): void
    {
        $this->getJson('/api/v1/salud')->assertOk()->assertExactJson(['estado' => 'ok', 'mongo' => 'ok']);
    }

    public function test_salud_503_si_mongo_no_responde_y_no_filtra_la_uri(): void
    {
        config(['mongo.uri' => 'mongodb://usuario:secreto@127.0.0.1:1']);

        $r = $this->getJson('/api/v1/salud')->assertStatus(503)->assertJsonPath('status', 503); // problem+json, como todo error de /api/v1

        $this->assertStringNotContainsString('mongodb://', $r->getContent());
        $this->assertStringNotContainsString('secreto', $r->getContent());
    }

    public function test_canal_json_escribe_una_linea_json_con_nivel_y_mensaje(): void
    {
        $ruta = storage_path('logs/prueba-json.log');
        @unlink($ruta);
        config(['logging.channels.json.path' => $ruta]);

        Log::channel('json')->warning('hola', ['x' => 1]);

        $linea = json_decode(trim(file_get_contents($ruta)), true);
        $this->assertSame('hola', $linea['mensaje']);
        $this->assertSame('WARNING', $linea['nivel']);
        @unlink($ruta);
    }
}
