<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('peru:sire-descargar')->monthlyOn(2, '08:00')->withoutOverlapping();

Schedule::command('queue:prune-batches')->dailyAt('03:00')->withoutOverlapping();

Schedule::command('queue:prune-failed --hours=720')->dailyAt('03:05')->withoutOverlapping();
