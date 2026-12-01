<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Riego automático: se pone al día cada minuto (idempotente).
Schedule::command('trees:auto-care')->everyMinute()->withoutOverlapping();
