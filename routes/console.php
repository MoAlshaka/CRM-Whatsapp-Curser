<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('backup:run')->dailyAt('02:00');
Schedule::command('backup:prune')->dailyAt('02:30');
Schedule::command('tasks:notify-due')->hourly();
