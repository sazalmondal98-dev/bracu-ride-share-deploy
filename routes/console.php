<?php

use App\Services\NotificationService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(NotificationService::class)->dispatchDepartureRemindersForAllUsers())
    ->everyFiveMinutes()
    ->name('departure-reminders')
    ->withoutOverlapping();
