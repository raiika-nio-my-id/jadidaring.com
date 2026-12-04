<?php

namespace App\Services;

use App\Http\Controllers\ClayController;
use App\Models\Article;
use App\Models\BedtimeStory;
use App\Models\NewsTopic;
use App\Models\PushSubscription;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Support\Facades\Log;
use Minishlink\WebPush\Subscription;
use Minishlink\WebPush\WebPush as WebPushClient;

/**
 * Web Push: who gets what, and the actual sending (VAPID, minishlink/web-push).
 * Every entry point is a no-op while the VAPID keys are missing.
 */
final class WebPush
{
    public static function enabled(): bool
    {
        return trim((string) config('webpush.public_key')) !== '' && trim((string) config('webpush.private_key')) !== '';
    }

    public static function publicKey(): ?string
    {
        return self::enabled() ? (string) config('webpush.public_key') : null;
    }

    /**
     * Enabled news topics in site order.
     *
     * @return list<array{slug: string, name: string}>
     */
    public static function topics(): array
    {
        $enabled = NewsTopic::query()->where('enabled', true)->pluck('slug')->all();
        $out = [];

        foreach (ClayController::TOPICS as $slug => $name) {
            if (in_array($slug, $enabled, true)) {
                $out[] = ['slug' => $slug, 'name' => $name];
            }
        }

        return $out;
    }

    /** @return list<string> */
    public static function topicSlugs(): array
    {
        return array_column(self::topics(), 'slug');
    }

    /**
     * Subscriptions that should get this article, one entry per subscription.
     *
     * @return list<PushSubscription>
     */
    public static function recipientsForArticle(Article $article): array
    {
        $isMustKnow = (bool) $article->is_must_know;
        $out = [];

        PushSubscription::query()
            ->where(function ($q) use ($isMustKnow): void {
                $q->where('all_topics', true)->orWhereNotNull('topics');

                if ($isMustKnow) {
                    $q->orWhere('must_know', true);
                }
            })
            ->chunkById(200, function ($subs) use (&$out, $article, $isMustKnow): void {
                foreach ($subs as $sub) {
                    if ($sub->wantsArticle((string) $article->topic, $isMustKnow)) {
                        $out[$sub->id] = $sub;
                    }
                }
            });

        return array_values($out);
    }

    /** @return list<PushSubscription> */
    public static function recipientsForBedtime(): array
    {
        return PushSubscription::query()->where('bedtime_stories', true)->orderBy('id')->get()->unique('id')->values()->all();
    }

    /**
     * @return array{title: string, body: string, url: string, icon: string, badge: string, tag: string, kind: string}
     */
    public static function articlePayload(Article $article): array
    {
        $topic = ClayController::TOPICS[$article->topic] ?? ucfirst((string) $article->topic);

        return [
            'title' => ($article->is_must_know ? 'Penting · ' : '').$topic.' · Jadidaring',
            'body' => self::clip((string) $article->title, 140),
            'url' => $article->url(),
            'icon' => '/web-app-manifest-192x192.png?v=2',
            'badge' => '/images/push-badge-96.png?v=1',
            'tag' => 'jd-berita-'.$article->id,
            'kind' => 'berita',
        ];
    }

    /**
     * @return array{title: string, body: string, url: string, icon: string, badge: string, tag: string, kind: string}
     */
    public static function bedtimePayload(BedtimeStory $story): array
    {
        return [
            'title' => 'Dongeng malam ini 🌙',
            'body' => self::clip((string) $story->title, 140),
            'url' => $story->url(),
            'icon' => '/web-app-manifest-192x192.png?v=2',
            'badge' => '/images/push-badge-96.png?v=1',
            'tag' => 'jd-dongeng-'.$story->id,
            'kind' => 'dongeng',
        ];
    }

    /**
     * Send one payload to many subscriptions. Gone subscriptions (404/410) are deleted.
     *
     * @param  iterable<PushSubscription>  $subscriptions
     * @param  array<string, string>  $payload
     * @return array{sent: int, failed: int, removed: int}
     */
    public static function send(iterable $subscriptions, array $payload): array
    {
        $stats = ['sent' => 0, 'failed' => 0, 'removed' => 0];

        if (! self::enabled()) {
            return $stats;
        }

        $byEndpoint = [];
        $client = self::client();
        $json = (string) json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        foreach ($subscriptions as $sub) {
            $byEndpoint[$sub->endpoint] = $sub;
            $client->queueNotification(Subscription::create([
                'endpoint' => $sub->endpoint,
                'publicKey' => $sub->public_key,
                'authToken' => $sub->auth_token,
                'contentEncoding' => $sub->content_encoding ?: 'aes128gcm',
            ]), $json);
        }

        $delivered = [];

        foreach ($client->flush() as $report) {
            $sub = $byEndpoint[$report->getEndpoint()] ?? null;

            if ($report->isSuccess()) {
                $stats['sent']++;

                if ($sub) {
                    $delivered[] = $sub->id;
                }

                continue;
            }

            if ($report->isSubscriptionExpired()) {
                $stats['removed']++;
                $sub?->delete();

                continue;
            }

            $stats['failed']++;
            Log::warning('webpush.failed', ['status' => $report->getResponse()?->getStatusCode(), 'reason' => mb_substr($report->getReason(), 0, 200)]);
        }

        if ($delivered !== []) {
            PushSubscription::query()->whereIn('id', $delivered)->update(['last_notified_at' => now()]);
        }

        return $stats;
    }

    /** The minishlink client; separate so tests can swap the HTTP transport. */
    public static function client(): WebPushClient
    {
        $factory = new HttpFactory;
        $push = new WebPushClient(
            ['VAPID' => [
                'subject' => (string) config('webpush.subject'),
                'publicKey' => (string) config('webpush.public_key'),
                'privateKey' => (string) config('webpush.private_key'),
            ]],
            ['TTL' => (int) config('webpush.ttl', 21600), 'urgency' => 'normal', 'batchSize' => 50],
            app()->bound('webpush.http') ? app('webpush.http') : new Client(['timeout' => 10, 'connect_timeout' => 5, 'http_errors' => false]),
            $factory,
            $factory,
        );
        $push->setReuseVAPIDHeaders(true);

        return $push;
    }

    private static function clip(string $text, int $max): string
    {
        $text = trim(preg_replace('/\s+/', ' ', $text) ?? $text);

        return mb_strlen($text) > $max ? rtrim(mb_substr($text, 0, $max - 1)).'…' : $text;
    }
}
