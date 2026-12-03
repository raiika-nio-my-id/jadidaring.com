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
        return ['sources' => 'array', 'faq' => 'array', 'poll_options' => 'array', 'published_at' => 'datetime', 'image_updated_at' => 'datetime', 'is_must_know' => 'boolean', 'push_notified_at' => 'datetime', 'meter_value' => 'integer'];
    }

    protected static function booted(): void
    {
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
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function url(): string
    {
        return '/berita/'.$this->topic.'/'.$this->slug;
    }
}
