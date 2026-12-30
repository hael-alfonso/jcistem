<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('chapter:backup')->timezone('Asia/Manila')->dailyAt('02:00')->withoutOverlapping();
Schedule::command('pms:reminders')->timezone('Asia/Manila')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('members:remove-inactive')->timezone('Asia/Manila')->dailyAt('02:30')->withoutOverlapping();
Schedule::command('workspace:prune-history')->timezone('Asia/Manila')->dailyAt('03:15')->withoutOverlapping();
Schedule::command('projects:archive-completed')->everyMinute()->withoutOverlapping(10)
    ->appendOutputTo(storage_path('logs/scheduled-project-archive.log'));
