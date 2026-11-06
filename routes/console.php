<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:sync-hari-libur --all')
    ->monthly()
    ->withoutOverlapping();

Schedule::command('magang:sync-periode')
    ->daily()
    ->withoutOverlapping();

Schedule::command('presensi:kirim-pengingat')
    ->weekdays()
    ->at('07:30')
    ->withoutOverlapping();
