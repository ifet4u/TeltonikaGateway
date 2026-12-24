<?php

use App\Jobs\PollTeltonikaSmsJob;
use App\Jobs\RefreshTeltonikaHealthJob;
use Illuminate\Support\Facades\Schedule;

$pollSeconds = (int) config('teltonika.poll_seconds', 20);

if ($pollSeconds <= 15) {
    Schedule::job(new PollTeltonikaSmsJob())->everyFifteenSeconds()->withoutOverlapping();
} elseif ($pollSeconds <= 20) {
    Schedule::job(new PollTeltonikaSmsJob())->everyTwentySeconds()->withoutOverlapping();
} elseif ($pollSeconds <= 30) {
    Schedule::job(new PollTeltonikaSmsJob())->everyThirtySeconds()->withoutOverlapping();
} else {
    Schedule::job(new PollTeltonikaSmsJob())->everyMinute()->withoutOverlapping();
}

Schedule::job(new RefreshTeltonikaHealthJob())->everyMinute()->withoutOverlapping();
Schedule::command('gateway:prune')->dailyAt('03:30');
