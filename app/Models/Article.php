<?php

namespace App\Models;

use App\Jobs\SendWebPushNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Article extends Model
{
    public const STATUSES = ['draft', 'published', 'hidden'];

    protected $fillable = ['topic', 'slug', 'title', 'summary', 'body', 'image_url', 'image_path', 'image_alt', 'image_credit', 'image_source_url', 'image_license', 'image_updated_at', 'sources', 'status', 'published_at', 'is_must_know', 'meta_description', 'faq', 'poll_question', 'poll_options', 'meter_label', 'meter_value', 'meter_min_label', 'meter_max_label', 'meter_reason', 'meter_tone'];

    protected function casts(): array
    {
        return ['sources' => 'array', 'faq' => 'array', 'poll_options' => 'array', 'published_at' => 'datetime', 'image_updated_at' => 'datetime', 'is_must_know' => 'boolean', 'push_notified_at' => 'datetime', 'redirected_at' => 'datetime', 'redirect_hid' => 'boolean', 'meter_value' => 'integer', 'word_count' => 'integer'];
    }

    protected static function booted(): void
    {
        // Thin-content rule (AdSense/SEO): the body word count decides noindex + sitemap exclusion, see isThin().
        static::saving(function (Article $article): void {
            if ($article->isDirty('body') || $article->word_count === null) {
                $article->word_count = self::countWords((string) $article->body);
            }
        });

        // Every publish path (bot API, /admin form, unhide) ends in a save: push once when it becomes visible.
        static::saved(function (Article $article): void {
            if ($article->wasRecentlyCreated || $article->wasChanged(['status', 'published_at'])) {
                SendWebPushNotification::dispatchIfDue($article);
            }
        });
    }

    public function comments(): HasMany
    {
        return $this->hasMany(ArticleComment::class);
    }

    public function scopeVisible(Builder $query): Builder
    {
        // An article that redirects to another one is never visible, whatever its status says.
        return $query->where('status', 'published')->where('published_at', '<=', now())->whereNull('redirect_to_article_id');
    }

    /** Same rule as scopeVisible, for a loaded model. */
    public function isLive(): bool
    {
        return $this->status === 'published' && $this->published_at !== null && $this->published_at->lte(now()) && $this->redirect_to_article_id === null;
    }

    /** Words in an article body (markup like "## ", "- ", "**" ignored; a word = a token with a letter or digit). */
    public static function countWords(string $body): int
    {
        $tokens = preg_split('/\s+/u', trim(str_replace(['**', '#'], ' ', $body))) ?: [];

        return count(array_filter($tokens, fn (string $t): bool => preg_match('/[\p{L}\p{N}]/u', $t) === 1));
    }

    /** Body words below which a published article is noindexed and left out of the sitemaps (0 disables the rule). */
    public static function minIndexWords(): int
    {
        return max(0, (int) config('singlepage.news_noindex_min_words', 300));
    }

    public function isThin(): bool
    {
        return self::isThinCount($this->word_count ?? self::countWords((string) $this->body));
    }

    public static function isThinCount(?int $words): bool
    {
        $min = self::minIndexWords();

        return $min > 0 && $words !== null && $words < $min;
    }

    /** @return array<int, int> ids of visible thin articles (as keys), for filtering cached article lists */
    public static function thinVisibleIds(): array
    {
        $min = self::minIndexWords();

        return $min > 0 ? array_flip(self::query()->visible()->whereNotNull('word_count')->where('word_count', '<', $min)->pluck('id')->all()) : [];
    }

    /** Articles search engines may index: not thin (unknown counts are treated as indexable). */
    public function scopeIndexable(Builder $query): Builder
    {
        $min = self::minIndexWords();

        return $min > 0 ? $query->where(fn (Builder $q) => $q->whereNull('word_count')->orWhere('word_count', '>=', $min)) : $query;
    }

    public function url(): string
    {
        return '/berita/'.$this->topic.'/'.$this->slug;
    }
}
