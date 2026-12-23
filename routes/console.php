<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(fn () => app(\App\Services\OrderFinancialWorkflow::class)->releaseDue())
    ->everyMinute()
    ->name('release-due-publisher-escrow')
    ->withoutOverlapping();
