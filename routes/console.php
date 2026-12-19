<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('summaries:daily')->dailyAt('00:10');
Schedule::command('retention:prune')->dailyAt('02:00');
Schedule::command('backup:database')->weeklyOn(0, '03:00');
Schedule::command('visits:auto-checkout')->dailyAt('23:00');
