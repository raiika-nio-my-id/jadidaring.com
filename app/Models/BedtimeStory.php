<?php

namespace App\Models;

use App\Jobs\SendWebPushNotification;
use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

class BedtimeStory extends Model
{
    use HasFactory;

    public const STATUSES = ['draft', 'published'];

    /** Optional Indonesian-version fields, accepted by the admin form and the admin API. */
    public const TRANSLATION_FIELDS = ['title_id', 'slug_id', 'author_origin_id', 'summary_id', 'body_id', 'moral_id'];

    /** Indonesian titles lead with this word ("Dongeng Musisi Kota Bremen") so they match how people search. */
    public const ID_TITLE_WORD = 'Dongeng';

    public const SLUG_PATTERN = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    protected $fillable = [
        'title',
        'slug',
        'author',
        'author_origin',
        'adapter',
        'language',
        'summary',
        'body',
        'moral',
        'title_id',
        'slug_id',
        'author_origin_id',
        'summary_id',
        'body_id',
        'moral_id',
        'image_url',
        'image_path',
        'image_alt',
        'image_credit',
        'image_source_url',
        'image_license',
        'image_updated_at',
        'status',
        'published_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
            'image_updated_at' => 'datetime',
            'push_notified_at' => 'datetime',
        ];
    }

    /** Timezone assumed for a published_at value written without an offset (admin form, API). */
    public const INPUT_TIMEZONE = 'Asia/Makassar';

    /**
     * Store published_at in the app timezone, honouring any ISO 8601 offset ("+08:00", "Z").
     * Values without an offset are read as WITA.
     */
    protected function publishedAt(): Attribute
    {
        return Attribute::make(
            set: fn (mixed $value): ?string => self::normalizeTime($value)?->format('Y-m-d H:i:s'),
        );
    }

    public static function normalizeTime(mixed $value): ?Carbon
    {
        if ($value === null || $value === '') {
            return null;
        }

        $time = $value instanceof DateTimeInterface
            ? Carbon::instance($value)
            : Carbon::parse((string) $value, self::INPUT_TIMEZONE);

        return $time->setTimezone((string) config('app.timezone'));
    }

    protected static function booted(): void
    {
        static::saving(function (BedtimeStory $story): void {
            if ($story->summary === null || trim((string) $story->summary) === '') {
                $story->summary = self::deriveSummary((string) $story->body);
            }

            $rawTitleId = trim((string) $story->title_id);
            $story->title_id = $rawTitleId === '' ? null : self::dongengTitle($rawTitleId);

            if (! $story->hasTranslation()) {
                $story->slug_id = null;
                $story->summary_id = null;

                return;
            }

            if (trim((string) $story->slug_id) === '') {
                $story->slug_id = self::uniqueSlugId(self::stripTitleWord($rawTitleId), $story->id);
            }

            if (trim((string) $story->summary_id) === '') {
                $story->summary_id = self::deriveSummary((string) $story->body_id);
            }
        });

        // Push once when the story becomes visible; stories scheduled for later are picked up by the per-minute sweep.
        static::saved(function (BedtimeStory $story): void {
            if ($story->wasRecentlyCreated || $story->wasChanged(['status', 'published_at'])) {
                SendWebPushNotification::dispatchIfDue($story);
            }
        });
    }

    /** "Singa dan Tikus" becomes "Dongeng Singa dan Tikus"; "Kisah Peter Rabbit" becomes "Dongeng Peter Rabbit"; "Fabel …" stays. */
    public static function dongengTitle(string $title): string
    {
        $title = trim($title);

        if (preg_match('/^(Dongeng|Fabel)\b/iu', $title) === 1) {
            return $title;
        }

        return Str::limit(self::ID_TITLE_WORD.' '.self::stripTitleWord($title), 160, '');
    }

    /** The title without a leading "Dongeng"/"Fabel"/"Kisah"/"Cerita" (used for the Indonesian URL slug). */
    public static function stripTitleWord(string $title): string
    {
        $bare = trim((string) preg_replace('/^(Dongeng|Fabel|Kisah|Cerita)\s+/iu', '', trim($title)));

        return $bare !== '' ? $bare : trim($title);
    }

    /** Title shown as H1/card title: the Indonesian title when there is one, else the English one. */
    public function displayTitle(): string
    {
        return trim((string) $this->title_id) !== '' ? trim((string) $this->title_id) : (string) $this->title;
    }

    public static function deriveSummary(string $body): string
    {
        $clean = preg_replace('/\s+/', ' ', trim(strip_tags($body))) ?? '';

        return Str::limit($clean, 160, '…');
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('status', 'published')->where('published_at', '<=', now());
    }

    public function url(): string
    {
        return '/bed-time-stories/'.$this->slug;
    }

    /** True when both the Indonesian title and body are present. */
    public function hasTranslation(): bool
    {
        return trim((string) $this->title_id) !== '' && trim((string) $this->body_id) !== '';
    }

    /** Public URL of the Indonesian version, or null when there is none. */
    public function urlId(): ?string
    {
        return $this->hasTranslation() && $this->slug_id ? '/id/dongeng/'.$this->slug_id : null;
    }

    public function scopeTranslated(Builder $query): Builder
    {
        return $query->whereNotNull('slug_id')->whereNotNull('title_id')->whereNotNull('body_id');
    }

    /**
     * Validation rules for the optional Indonesian fields.
     *
     * @return array<string, list<mixed>>
     */
    public static function translationRules(?int $ignoreId = null, bool $partial = false): array
    {
        $opt = $partial ? ['sometimes', 'nullable'] : ['nullable'];

        return [
            'title_id' => [...$opt, 'string', 'min:3', 'max:160'],
            'slug_id' => [...$opt, 'string', 'max:160', 'regex:'.self::SLUG_PATTERN, 'unique:bedtime_stories,slug_id'.($ignoreId ? ','.$ignoreId : '')],
            'author_origin_id' => [...$opt, 'string', 'max:120'],
            'summary_id' => [...$opt, 'string', 'max:300'],
            'body_id' => [...$opt, 'string', 'max:20000'],
            'moral_id' => [...$opt, 'string', 'max:2000'],
        ];
    }

    /**
     * Cross-field checks for the Indonesian version after merging with stored values:
     * body_id needs title_id (title_id alone is fine: it titles the English page of a story without a translation),
     * and body_id is plain text.
     *
     * @param  array<string, mixed>  $merged
     * @return array<string, string>
     */
    public static function translationErrors(array $merged): array
    {
        $title = trim((string) ($merged['title_id'] ?? ''));
        $body = trim((string) ($merged['body_id'] ?? ''));
        $errors = [];

        if ($body !== '' && $title === '') {
            $errors['title_id'] = 'title_id is required when body_id is set.';
        }

        if ($body !== '' && strip_tags($body) !== $body) {
            $errors['body_id'] = 'HTML tags are not allowed in body_id.';
        }

        return $errors;
    }

    private static function uniqueSlugId(string $title, ?int $ignoreId): string
    {
        $base = Str::slug($title) ?: 'dongeng';
        $slug = $base;
        $n = 2;

        while (self::query()->where('slug_id', $slug)->when($ignoreId, fn (Builder $q) => $q->where('id', '!=', $ignoreId))->exists()) {
            $slug = $base.'-'.$n++;
        }

        return $slug;
    }

    /**
     * @return list<string>
     */
    public function paragraphsId(): array
    {
        return self::splitParagraphs((string) $this->body_id);
    }

    /**
     * @return list<string>
     */
    public function paragraphs(): array
    {
        return self::splitParagraphs((string) $this->body);
    }

    /**
     * @return list<string>
     */
    private static function splitParagraphs(string $body): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/\R{2,}/', $body) ?: [])));

        if (count($parts) <= 1) {
            $parts = array_values(array_filter(array_map('trim', preg_split('/\R/', $body) ?: [])));
        }

        return $parts;
    }
}
