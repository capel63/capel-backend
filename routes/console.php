<?php

use Illuminate\Support\Facades\Schedule;

Schedule::command('capel:sync-product-images --max=500')->cron('0 * * * *')->timezone('Asia/Kolkata')->withoutOverlapping(60);
Schedule::command('capel:sync-product-images --max=100')->everyMinute()->withoutOverlapping(60);

foreach (['category', 'banner', 'slider'] as $kind) {
    Schedule::command("capel:sync-images {$kind} --max=100")->cron('0 * * * *')->timezone('Asia/Kolkata')->withoutOverlapping(60);
    Schedule::command("capel:sync-images {$kind} --max=100")->everyMinute()->withoutOverlapping(60);
}

Schedule::command('capel:send-campaigns')->everyTenSeconds()->withoutOverlapping(360)->runInBackground();
Schedule::command('capel:send-notifications')->everyTenSeconds()->withoutOverlapping(15)->runInBackground();
Schedule::command('capel:unblock-businesses')->everyFifteenMinutes()->withoutOverlapping(30);
Schedule::command('capel:backup-database')->dailyAt('23:55')->timezone('Asia/Kolkata')->withoutOverlapping(30);
