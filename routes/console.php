<?php

use App\Models\Notification;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sanctum:prune-expired --hours=24')->daily();
Schedule::command('model:prune', ['--model' => [Notification::class]])->daily();
Schedule::command('pregnancies:notify-without-closure')->dailyAt('07:00');
