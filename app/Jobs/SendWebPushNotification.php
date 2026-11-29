<?php

namespace App\Jobs;

use App\Models\Article;
use App\Models\BedtimeStory;
use App\Services\WebPush;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/**
 * Push one newly published news article or Bed Time Story to the matching subscriptions.
 * Claims the item (push_notified_at) first, so it is sent at most once however often it is dispatched.
 */
class SendWebPushNotification implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public const KIND_NEWS = 'news';

    public const KIND_BEDTIME = 'bedtime';

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(public string $kind, public int $itemId)
    {
        $this->onConnection((string) config('webpush.queue_connection', 'database'));
        $this->onQueue((string) config('webpush.queue', 'push'));
    }

    public static function forArticle(Article $article): self
    {
        return new self(self::KIND_NEWS, (int) $article->id);
    }

    public static function forBedtime(BedtimeStory $story): self
    {
        return new self(self::KIND_BEDTIME, (int) $story->id);
    }

    /**
     * Queue a push for a visible, not-yet-notified, recent item. Safe to call from any save path.
     */
    public static function dispatchIfDue(Article|BedtimeStory $item): void
    {
        if (! WebPush::enabled() || ! self::isDue($item)) {
            return;
        }

        dispatch($item instanceof Article ? self::forArticle($item) : self::forBedtime($item))->afterCommit();
    }

    public static function isDue(Article|BedtimeStory $item): bool
    {
        $at = $item->published_at;

        return $item->status === 'published'
            && $item->push_notified_at === null
            && $at !== null
            && $at->lte(now())
            && $at->gte(now()->subHours((int) config('webpush.max_age_hours', 24)));
    }

    public function handle(): void
    {
        if (! WebPush::enabled()) {
            return;
        }

        $model = $this->kind === self::KIND_NEWS ? Article::class : BedtimeStory::class;
        $item = $model::query()->find($this->itemId);

        if (! $item instanceof Model || ! self::isDue($item) || ! $this->claim($item)) {
            return;
        }

        if ($item instanceof Article) {
            WebPush::send(WebPush::recipientsForArticle($item), WebPush::articlePayload($item));
        } else {
            WebPush::send(WebPush::recipientsForBedtime(), WebPush::bedtimePayload($item));
        }
    }

    private function claim(Article|BedtimeStory $item): bool
    {
        return $item->newQuery()->whereKey($item->getKey())->whereNull('push_notified_at')->toBase()->update(['push_notified_at' => now()]) === 1;
    }
}
