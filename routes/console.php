<?php

use Illuminate\Support\Facades\Schedule;

// Server cron: * * * * * cd /var/www/stigmacult/current && php artisan schedule:run
Schedule::command('stigmacult:subscription-reminders')->dailyAt('10:00')->withoutOverlapping();
Schedule::command('stigmacult:backup')->dailyAt('03:30')->withoutOverlapping()->onOneServer();
Schedule::command('queue:prune-failed --hours=720')->weekly();
