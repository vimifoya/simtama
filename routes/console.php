<?php

use Illuminate\Support\Facades\Schedule;

/*
| Hosting tanpa daemon: cukup satu cron per menit
|   * * * * * cd /path/simtama && php artisan schedule:run >> /dev/null 2>&1
| Antrean (email, notifikasi) diproses dari scheduler, bukan worker permanen.
*/
Schedule::command('queue:work --stop-when-empty --tries=3 --max-time=50')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=720')->daily();
