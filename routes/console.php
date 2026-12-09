<?php

use App\Services\ApuntesService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

if (config('respaldos.programado')) {
    Schedule::command('mongo:respaldar')->weeklyOn(0, '02:00')->withoutOverlapping();
    Schedule::command('mongo:rotar-respaldos')->weeklyOn(0, '03:00')->withoutOverlapping();
}

if (config('tareas.segundo_plano')) {
    Schedule::command('tareas:procesar --una --max=20')->everyMinute()->withoutOverlapping();
}

Schedule::call(fn () => app(ApuntesService::class)->purgarPdf((int) config('tareas.retencion_dias')))->daily()->name('purgar-pdf');
