<?php

namespace App\Console\Commands;

use App\Models\Article;
use App\Models\BedtimeStory;
use App\Models\NewsTopic;
use App\Models\PushSubscription;
use App\Services\WebPush;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Read-only Web Push diagnostics for production. Prints subscription prefs (never
 * endpoints or keys), recent articles' push_notified_at, queue depth, and recent log lines.
 */
class PushDiag extends Command
{
    protected $signature = 'push:diag {--hours=36 : How many hours of articles to list (1..72)}';

    protected $description = 'Read-only Web Push diagnostics (no endpoints, keys, or sends)';

    public function handle(): int
    {
        $hours = (int) $this->option('hours');
        if ($hours < 1 || $hours > 72) {
            $this->error('--hours must be 1..72');

            return self::FAILURE;
        }

        $tz = 'Asia/Makassar';
        $this->line('now='.now()->timezone($tz)->format('Y-m-d H:i:s').' WITA');
        $this->line('webpush enabled='.var_export(WebPush::enabled(), true)
            .' queue_connection='.(string) config('webpush.queue_connection')
            .' queue='.(string) config('webpush.queue')
            .' max_age_hours='.(int) config('webpush.max_age_hours')
            .' public_key_len='.strlen((string) config('webpush.public_key')));
        $this->line('enabled_topic_slugs='.implode(',', WebPush::topicSlugs()));
        $disabled = NewsTopic::query()->where('enabled', false)->orderBy('slug')->pluck('slug')->all();
        $this->line('disabled_topic_slugs='.($disabled === [] ? '-' : implode(',', $disabled)));

        $this->line('-- subscriptions (id, user_id, prefs, last_notified, updated; no endpoints/keys)');
        $subs = PushSubscription::query()->orderByDesc('id')->limit(20)->get();
        $this->line('subscription_count='.PushSubscription::query()->count().' showing='.$subs->count());
        foreach ($subs as $s) {
            $this->line($this->describeSub($s, $tz));
        }

        $since = now()->subHours($hours);
        $this->line('-- articles published since '.$since->timezone($tz)->format('Y-m-d H:i:s').' WITA');
        $articles = Article::query()->where('published_at', '>=', $since)->orderByDesc('published_at')->limit(50)->get();
        $this->line('article_count='.$articles->count());
        foreach ($articles as $a) {
            $this->line(sprintf(
                'id=%d topic=%s must_know=%s status=%s published=%s push_notified=%s title=%s',
                $a->id,
                $a->topic,
                $a->is_must_know ? '1' : '0',
                $a->status,
                $this->ts($a->published_at, $tz),
                $this->ts($a->push_notified_at, $tz),
                $this->clip((string) $a->title, 90)
            ));
        }

        $this->line('-- bedtime stories published since '.$since->timezone($tz)->format('Y-m-d H:i:s').' WITA');
        $stories = BedtimeStory::query()->where('published_at', '>=', $since)->orderByDesc('published_at')->limit(20)->get();
        $this->line('bedtime_count='.$stories->count());
        foreach ($stories as $s) {
            $this->line(sprintf(
                'id=%d status=%s published=%s push_notified=%s title=%s',
                $s->id,
                $s->status,
                $this->ts($s->published_at, $tz),
                $this->ts($s->push_notified_at, $tz),
                $this->clip((string) $s->title, 90)
            ));
        }

        $this->line('-- queue');
        $jobsTable = (string) config('queue.connections.database.table', 'jobs');
        if (Schema::hasTable($jobsTable)) {
            $total = DB::table($jobsTable)->count();
            $this->line('jobs_table='.$jobsTable.' total='.$total);
            foreach (DB::table($jobsTable)->selectRaw('queue, count(*) c, min(available_at) first_at, max(available_at) last_at')->groupBy('queue')->get() as $row) {
                $this->line('jobs queue='.$row->queue.' count='.$row->c
                    .' first_available='.$this->unix($row->first_at, $tz)
                    .' last_available='.$this->unix($row->last_at, $tz));
            }
            if ($total === 0) {
                $this->line('jobs queue=- count=0');
            }
        } else {
            $this->line('jobs_table='.$jobsTable.' missing');
        }

        if (Schema::hasTable('failed_jobs')) {
            $failed = DB::table('failed_jobs')->count();
            $this->line('failed_jobs='.$failed);
            foreach (DB::table('failed_jobs')->orderByDesc('id')->limit(8)->get(['id', 'queue', 'failed_at', 'payload', 'exception']) as $f) {
                $this->line(sprintf(
                    'failed id=%d queue=%s at=%s class=%s err=%s',
                    $f->id,
                    $f->queue ?: '-',
                    $this->ts($f->failed_at ? Carbon::parse($f->failed_at) : null, $tz),
                    $this->jobClass((string) $f->payload),
                    $this->clip($this->redact((string) ($f->exception ?? '')), 160)
                ));
            }
        } else {
            $this->line('failed_jobs=missing');
        }

        $this->line('-- recent webpush log lines (redacted)');
        $this->dumpLogs();

        return self::SUCCESS;
    }

    private function describeSub(PushSubscription $s, string $tz): string
    {
        $host = (string) parse_url((string) $s->endpoint, PHP_URL_HOST);
        $topics = array_values($s->topics ?? []);
        $prefs = implode('/', array_filter([
            $s->must_know ? 'must_know' : '',
            $s->all_topics ? 'all_topics' : '',
            'topics=['.implode(',', $topics).']',
            $s->bedtime_stories ? 'bedtime' : '',
        ]));

        return sprintf(
            'id=%d user_id=%s service=%s prefs=%s last_notified=%s updated=%s created=%s',
            $s->id,
            $s->user_id ?? 'null',
            $host,
            $prefs,
            $this->ts($s->last_notified_at, $tz),
            $this->ts($s->updated_at, $tz),
            $this->ts($s->created_at, $tz)
        );
    }

    private function ts(?Carbon $t, string $tz): string
    {
        return $t ? $t->timezone($tz)->format('Y-m-d H:i:s').' WITA' : 'null';
    }

    private function unix(mixed $value, string $tz): string
    {
        if ($value === null || $value === '') {
            return 'null';
        }

        return Carbon::createFromTimestamp((int) $value, $tz)->format('Y-m-d H:i:s').' WITA';
    }

    private function jobClass(string $payload): string
    {
        $json = json_decode($payload, true);
        if (! is_array($json)) {
            return 'unknown';
        }

        $name = $json['displayName'] ?? $json['data']['commandName'] ?? 'unknown';

        return is_string($name) ? $name : 'unknown';
    }

    private function redact(string $text): string
    {
        $line = strtok($text, "\n") ?: $text;
        $line = preg_replace('#https?://\S+#', '[url]', $line) ?? $line;
        $line = preg_replace('/(password|passwd|pwd|secret|token|authorization|auth_token|public_key|private_key|endpoint|p256dh)=[^[:space:]]+/i', '$1=[redacted]', $line) ?? $line;

        return $line;
    }

    private function clip(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)).'…' : $text;
    }

    private function dumpLogs(): void
    {
        $path = storage_path('logs/laravel.log');
        if (! is_file($path)) {
            $this->line('log=absent');

            return;
        }
        $lines = [];
        $fh = fopen($path, 'r');
        if ($fh === false) {
            $this->line('log=unreadable');

            return;
        }
        // Read the last ~4000 lines without loading the whole file.
        $stat = fstat($fh);
        $size = (int) ($stat['size'] ?? 0);
        $start = max(0, $size - 512000);
        if ($start > 0) {
            fseek($fh, $start);
            fgets($fh);
        }
        while (($line = fgets($fh)) !== false) {
            if (preg_match('/webpush|SendWebPushNotification|push_notified/i', $line)) {
                $lines[] = $this->clip($this->redact($line), 240);
            }
        }
        fclose($fh);
        $lines = array_slice($lines, -25);
        if ($lines === []) {
            $this->line('log_matches=0');

            return;
        }
        foreach ($lines as $line) {
            $this->line($line);
        }
    }
}
