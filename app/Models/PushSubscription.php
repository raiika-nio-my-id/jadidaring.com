<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One browser push subscription (guest or member) and what it wants to hear about.
 *
 * @property string $endpoint
 * @property string $endpoint_hash
 * @property bool $must_know
 * @property bool $all_topics
 * @property list<string>|null $topics
 * @property bool $bedtime_stories
 */
class PushSubscription extends Model
{
    protected $fillable = [
        'endpoint', 'endpoint_hash', 'public_key', 'auth_token', 'content_encoding', 'user_id',
        'must_know', 'all_topics', 'topics', 'bedtime_stories', 'last_notified_at',
    ];

    protected $hidden = ['public_key', 'auth_token'];

    protected function casts(): array
    {
        return [
            'must_know' => 'boolean',
            'all_topics' => 'boolean',
            'topics' => 'array',
            'bedtime_stories' => 'boolean',
            'last_notified_at' => 'datetime',
        ];
    }

    public static function hashEndpoint(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public static function findByEndpoint(string $endpoint): ?self
    {
        return self::query()->where('endpoint_hash', self::hashEndpoint($endpoint))->first();
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Whether a published news article in $topic (flagged must-know or not) should reach this subscription. */
    public function wantsArticle(string $topic, bool $isMustKnow): bool
    {
        if ($this->all_topics) {
            return true;
        }

        if ($isMustKnow && $this->must_know) {
            return true;
        }

        return in_array($topic, $this->topics ?? [], true);
    }

    /**
     * @return array{must_know: bool, all_topics: bool, topics: list<string>, bedtime_stories: bool}
     */
    public function preferences(): array
    {
        return [
            'must_know' => $this->must_know,
            'all_topics' => $this->all_topics,
            'topics' => array_values($this->topics ?? []),
            'bedtime_stories' => $this->bedtime_stories,
        ];
    }
}
