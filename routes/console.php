<?php

use Illuminate\Support\Facades\Schedule;

// Planification : lancer « php artisan schedule:work » (ou une tâche cron « schedule:run » chaque minute)
Schedule::command('vigie:cycle')->everyTenMinutes()->withoutOverlapping();
Schedule::command('model:prune')->dailyAt('03:00');
