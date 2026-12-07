<?php

namespace Tests\Feature\V1;

use App\Support\Totp;
use MongoDB\BSON\ObjectId;
use Tests\Concerns\UsaMongoDePrueba;
use Tests\Support\MongoPrueba;
use Tests\TestCase;

class DosFactoresTest extends TestCase
{
    use UsaMongoDePrueba;

    private array $u;

    protected function setUp(): void
    {
        parent::setUp();
        $this->u = MongoPrueba::sembrarUsuarios();
    }

    private function sesion(string $rol): array
    {
        return MongoPrueba::sesion($this->u[$rol], $rol);
    }

    private function usuario(string $rol): object
    {
        return MongoPrueba::base()->selectCollection('usuarios')->findOne(['_id' => new ObjectId((string) $this->u[$rol]['_id'])]);
    }

    /** Activa y confirma el 2FA de un perfil; devuelve su secreto. */
    private function activarYConfirmar(string $rol): string
    {
        $secreto = $this->withSession($this->sesion($rol))->postJson('/api/v1/perfil/2fa/activar')->assertOk()->json('secreto');
        $this->withSession($this->sesion($rol))->postJson('/api/v1/perfil/2fa/confirmar', ['codigo' => Totp::codigo($secreto, time())])->assertOk();

        return $secreto;
    }

    private function login(string $rol, array $extra = [])
    {
        $cuenta = $this->u[$rol];

        return $this->postJson('/api/v1/sesion', ['correo' => $cuenta['correo'], 'password' => $cuenta['password']] + $extra);
    }

    // ---- Apagado (por defecto) ----

    public function test_apagado_no_existe_y_el_login_no_cambia(): void
    {
        $this->withSession($this->sesion('docente'))->postJson('/api/v1/perfil/2fa/activar')->assertNotFound();
        $this->login('docente')->assertOk();
    }

    public function test_apagado_ignora_un_2fa_activo_en_la_cuenta(): void
    {
        config(['seguridad.dos_factores' => true]);
        $this->activarYConfirmar('docente');
        config(['seguridad.dos_factores' => false]);

        $this->login('docente')->assertOk();
    }

    // ---- Encendido ----

    public function test_el_estudiante_no_puede_activarlo(): void
    {
        config(['seguridad.dos_factores' => true]);

        $this->withSession($this->sesion('estudiante'))->postJson('/api/v1/perfil/2fa/activar')->assertForbidden();
    }

    public function test_activar_confirmar_y_el_login_exige_codigo(): void
    {
        config(['seguridad.dos_factores' => true]);
        $secreto = $this->activarYConfirmar('docente');

        $this->login('docente')->assertUnauthorized()->assertJsonPath('requiere_2fa', true);
        $this->login('docente', ['codigo' => '000000'])->assertUnauthorized()->assertJsonMissingPath('requiere_2fa');
        $this->login('docente', ['codigo' => Totp::codigo($secreto, time() + 30)])->assertOk();
    }

    public function test_un_codigo_no_se_reutiliza(): void
    {
        config(['seguridad.dos_factores' => true]);
        $secreto = $this->activarYConfirmar('administrador'); // el paso de la confirmación ya quedó usado

        $this->login('administrador', ['codigo' => Totp::codigo($secreto, time())])->assertUnauthorized();

        $siguiente = Totp::codigo($secreto, time() + 30);
        $this->login('administrador', ['codigo' => $siguiente])->assertOk();
        $this->login('administrador', ['codigo' => $siguiente])->assertUnauthorized(); // mismo paso otra vez
    }

    public function test_un_codigo_fuera_de_ventana_se_rechaza(): void
    {
        config(['seguridad.dos_factores' => true]);
        $secreto = $this->activarYConfirmar('docente');

        $this->login('docente', ['codigo' => Totp::codigo($secreto, time() + 300)])->assertUnauthorized();
    }

    public function test_confirmar_con_codigo_malo_deja_el_2fa_sin_activar(): void
    {
        config(['seguridad.dos_factores' => true]);
        $this->withSession($this->sesion('docente'))->postJson('/api/v1/perfil/2fa/activar')->assertOk();
        $this->withSession($this->sesion('docente'))->postJson('/api/v1/perfil/2fa/confirmar', ['codigo' => '123456'])->assertUnauthorized();

        $this->login('docente')->assertOk(); // sin 2FA activo, entra con solo la clave
    }

    public function test_desactivar_exige_un_codigo_valido(): void
    {
        config(['seguridad.dos_factores' => true]);
        $secreto = $this->activarYConfirmar('docente');

        $this->withSession($this->sesion('docente'))->postJson('/api/v1/perfil/2fa/desactivar', ['codigo' => '000000'])->assertUnauthorized();
        $this->withSession($this->sesion('docente'))->postJson('/api/v1/perfil/2fa/desactivar', ['codigo' => Totp::codigo($secreto, time() + 30)])->assertOk();

        $this->assertObjectNotHasProperty('dos_factores', $this->usuario('docente'));
        $this->login('docente')->assertOk();
    }

    public function test_el_secreto_solo_sale_al_activar_y_nunca_en_otras_respuestas(): void
    {
        config(['seguridad.dos_factores' => true]);
        $secreto = $this->activarYConfirmar('docente');

        $perfil = $this->withSession($this->sesion('docente'))->getJson('/api/v1/perfil')->assertOk()->getContent();

        $this->assertStringNotContainsString($secreto, $perfil);
        $this->assertStringNotContainsString('dos_factores', $perfil);
    }
}
