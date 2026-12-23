<?php

use App\Jobs\PruneOrphanedFiles;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::job(new PruneOrphanedFiles)->dailyAt('03:30');

// There is no permanent worker on shared hosting: the scheduler drains the queue once a minute.
// It runs in-process because some hosts block proc_open. Keep it last, it may take up to a minute.
Schedule::call(fn () => Artisan::call('queue:work', [
    '--stop-when-empty' => true,
    '--max-time' => 50,
    '--tries' => 3,
]))->name('drain-queue')->everyMinute()->withoutOverlapping(5);
