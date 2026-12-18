<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPush;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Minishlink\WebPush\Subscription;

/**
 * One test notification for the owner's own devices only, never a broadcast.
 * Targets subscriptions linked to an admin account; with --recent-hours, falls back to
 * subscriptions created in that window, but only when there are at most 3 of them.
 * Without --send it is a dry run. Prints ids, dates and status codes, never endpoints or keys.
 */
class PushTest extends Command
{
    protected $signature = 'push:test {--send} {--recent-hours=}';

    protected $description = 'Dry-run or send one test Web Push to the admin\'s own subscriptions';

    private const MAX_RECENT = 3;

    public function handle(): int
    {
        $total = PushSubscription::query()->count();
        $adminIds = User::query()->where('role', UserRole::Admin->value)->pluck('id')->all();
        $admin = PushSubscription::query()->whereIn('user_id', $adminIds ?: [0])->orderBy('id')->get();
        $this->line("webpush enabled=".var_export(WebPush::enabled(), true)." total_subscriptions={$total} admin_accounts=".count($adminIds)." admin_linked={$admin->count()}");

        $hours = $this->option('recent-hours');
        $recent = collect();
        if ($hours !== null && $hours !== '') {
            if (! ctype_digit((string) $hours) || (int) $hours < 1 || (int) $hours > 72) {
                $this->error('--recent-hours must be 1..72');

                return self::FAILURE;
            }
            $recent = PushSubscription::query()->where('created_at', '>=', now()->subHours((int) $hours))->orderBy('id')->get();
            $this->line("created_last_{$hours}h={$recent->count()}");
        }

        $this->line('-- latest subscriptions (id, created_at, user_id, push service, prefs)');
        foreach (PushSubscription::query()->orderByDesc('id')->limit(15)->get() as $s) {
            $this->line($this->describe($s));
        }

        $targets = $admin;
        $how = 'admin-linked';
        if ($targets->isEmpty() && $recent->isNotEmpty()) {
            if ($recent->count() > self::MAX_RECENT) {
                $this->error("refusing: {$recent->count()} subscriptions in the window (max ".self::MAX_RECENT.'), cannot tell which is the owner');

                return self::FAILURE;
            }
            $targets = $recent;
            $how = "created-last-{$hours}h";
        }

        $this->line("targets ({$how}): ".($targets->isEmpty() ? 'none' : $targets->pluck('id')->implode(',')));

        if (! $this->option('send')) {
            $this->info('dry run: nothing sent');

            return self::SUCCESS;
        }
        if ($targets->isEmpty()) {
            $this->error('no owner subscription found: nothing sent');

            return self::FAILURE;
        }
        if (! WebPush::enabled()) {
            $this->error('VAPID keys missing: nothing sent');

            return self::FAILURE;
        }

        $this->sendEach($targets);

        return self::SUCCESS;
    }

    /** @param  Collection<int, PushSubscription>  $targets */
    private function sendEach(Collection $targets): void
    {
        $json = (string) json_encode(self::payload(), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $this->line('sending at '.now()->setTimezone('Asia/Makassar')->format('Y-m-d H:i:s').' WITA');

        foreach ($targets as $sub) {
            $client = WebPush::client();
            $client->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
            ]), $json);

            foreach ($client->flush() as $report) {
                $status = $report->getResponse()?->getStatusCode() ?? 'none';
                if ($report->isSuccess()) {
                    $sub->forceFill(['last_notified_at' => now()])->save();
                    $this->line("sub {$sub->id}: status={$status} ok");
                } elseif ($report->isSubscriptionExpired()) {
                    $sub->delete();
                    $this->line("sub {$sub->id}: status={$status} expired, deleted");
                } else {
                    $this->line("sub {$sub->id}: status={$status} failed reason=".mb_substr(preg_replace('#https?://\S+#', '[url]', $report->getReason()) ?? '', 0, 160));
                }
            }
        }
    }

    /** @return array<string, string> */
    public static function payload(): array
    {
        return [
            'title' => 'Tes notifikasi Jadidaring',
            'body' => 'Kalau kamu lihat logo JR di pojok kiri atas, badge baru sudah jalan ✅',
            'url' => '/',
            'icon' => '/web-app-manifest-192x192.png?v=2',
            'badge' => '/images/push-badge-96.png?v=1',
            // Unique per send, so a second test push shows as its own notification and Android can group them.
            'tag' => 'jd-berita-test-'.now()->format('YmdHis').'-'.bin2hex(random_bytes(4)),
            'kind' => 'berita',
        ];
    }

    private function describe(PushSubscription $s): string
    {
        $host = (string) parse_url((string) $s->endpoint, PHP_URL_HOST);
        $prefs = implode('/', array_filter([$s->must_know ? 'must_know' : '', $s->all_topics ? 'all_topics' : '', $s->topics ? 'topics' : '', $s->bedtime_stories ? 'bedtime' : '']));

        return "id={$s->id} created_at={$s->created_at?->setTimezone('Asia/Makassar')->format('Y-m-d H:i')}WITA user_id=".($s->user_id ?? 'null')." service={$host} prefs={$prefs}";
    }
}
