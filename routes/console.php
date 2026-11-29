<?php

use App\Jobs\SendWebPushNotification;
use App\Models\Article;
use App\Models\BedtimeStory;
use App\Services\WebPush;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Popular rankings from Google Analytics (cron runs `schedule:run` every minute in the scheduler container).
Schedule::command('stats:refresh-popular')->everyThreeHours()->withoutOverlapping()->runInBackground();

// Web Push: queue anything that became visible (incl. scheduled Bed Time Stories), then drain the push queue
// in this same process (no extra PHP boot, no long-running worker; 1 GB host). No-op without VAPID keys.
Schedule::call(function (): void {
    if (! WebPush::enabled()) {
        return;
    }

    $since = now()->subHours((int) config('webpush.max_age_hours', 24));

    foreach ([Article::class, BedtimeStory::class] as $model) {
        $model::query()->where('status', 'published')->whereNull('push_notified_at')
            ->whereBetween('published_at', [$since, now()])->limit(20)->get()
            ->each(fn ($item) => SendWebPushNotification::dispatchIfDue($item));
    }

    $connection = (string) config('webpush.queue_connection', 'database');

    if ($connection === 'database' && ! DB::table((string) config('queue.connections.database.table', 'jobs'))->where('queue', config('webpush.queue', 'push'))->exists()) {
        return;
    }

    Artisan::call('queue:work', [
        'connection' => $connection,
        '--queue' => (string) config('webpush.queue', 'push'),
        '--stop-when-empty' => true,
        '--max-time' => 50,
        '--memory' => 48,
        '--tries' => 1,
        '--timeout' => 120,
    ]);
})->name('webpush-dispatch')->everyMinute()->withoutOverlapping(5);
