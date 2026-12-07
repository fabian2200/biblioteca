<?php

namespace Tests\Feature;

use App\Exceptions\Handler;
use App\Http\Kernel;
use App\Http\Middleware\EncryptCookies;
use App\Http\Middleware\ExigirRol;
use App\Http\Middleware\TrimStrings;
use App\Http\Middleware\TrustProxies;
use App\Http\Middleware\VerifyCsrfToken;
use App\Providers\RouteServiceProvider;
use Illuminate\Foundation\Http\Middleware\ConvertEmptyStringsToNull;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class EstructuraTest extends TestCase
{
    public function test_ya_no_existen_los_kernel_ni_el_handler_antiguos(): void
    {
        $this->assertFalse(class_exists(Kernel::class));
        $this->assertFalse(class_exists(\App\Console\Kernel::class));
        $this->assertFalse(class_exists(Handler::class));
        $this->assertFalse(class_exists(RouteServiceProvider::class));
    }

    public function test_los_alias_de_middleware_siguen_activos(): void
    {
        $alias = app('router')->getMiddleware();

        $this->assertSame(ExigirRol::class, $alias['rol']);
        $this->assertSame(ExigirRol::class, $alias['autenticado']);
        $this->assertArrayHasKey('throttle', $alias);
    }

    public function test_el_middleware_global_y_el_grupo_web_son_los_propios(): void
    {
        $global = app(\Illuminate\Contracts\Http\Kernel::class)->getGlobalMiddleware();
        $this->assertContains(TrimStrings::class, $global);
        $this->assertContains(ConvertEmptyStringsToNull::class, $global);
        $this->assertContains(TrustProxies::class, $global);

        $web = app('router')->getMiddlewareGroups()['web'];
        $this->assertContains(VerifyCsrfToken::class, $web);
        $this->assertContains(EncryptCookies::class, $web);
        $this->assertContains(StartSession::class, $web);
    }

    public function test_la_api_v1_se_carga_con_el_grupo_web(): void
    {
        $respuesta = $this->getJson('/api/v1/salud')->assertOk()->assertJson(['estado' => 'ok']);

        $this->assertNotNull($respuesta->headers->getCookies() ? true : null, 'El grupo web debe iniciar sesión (cookies)');
        $this->assertSame('v1.salud', app('router')->getRoutes()->getByName('v1.salud')?->getName());
    }

    public function test_los_limitadores_siguen_definidos(): void
    {
        $this->assertNotNull(RateLimiter::limiter('login'));
        $this->assertNotNull(RateLimiter::limiter('api'));
    }
}
