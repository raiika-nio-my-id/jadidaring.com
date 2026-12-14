<?php

namespace App\Services;

use App\Models\BedtimeStory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;

/**
 * Data cache for Bed Time Stories public pages.
 */
class BedtimeCache
{
    private const TTL = 600;

    public const PER_PAGE = 12;

    public static function version(): int
    {
        return (int) Cache::get('bedtime:version', 1);
    }

    public static function bump(): void
    {
        Cache::forever('bedtime:version', self::version() + 1);
    }

    /**
     * @template T
     *
     * @param  callable(): T  $callback
     * @return T
     */
    public static function remember(string $key, callable $callback): mixed
    {
        return Cache::remember('bedtime:v'.self::version().':'.$key, self::TTL, $callback);
    }

    public static function total(string $lang = 'en'): int
    {
        return self::remember('total:'.$lang, fn (): int => self::query($lang)->count());
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function page(int $page, int $per = self::PER_PAGE, string $lang = 'en'): array
    {
        return self::remember('page:'.$lang.':'.$per.':'.$page, function () use ($page, $per, $lang): array {
            return self::query($lang)
                ->orderByDesc('published_at')->orderByDesc('id')
                ->offset(($page - 1) * $per)->limit($per)
                ->get()
                ->map(fn (BedtimeStory $s): array => self::card($s, $lang))->all();
        });
    }

    /**
     * English story by its slug, with Indonesian alternate data when a translation exists.
     *
     * @return array<string, mixed>|null
     */
    public static function find(string $slug): ?array
    {
        return self::remember('story:'.$slug, function () use ($slug): ?array {
            $story = BedtimeStory::query()->visible()->where('slug', $slug)->first();

            return $story instanceof BedtimeStory ? self::detail($story, 'en') : null;
        });
    }

    /**
     * Indonesian version by its slug_id; null when missing or not translated.
     *
     * @return array<string, mixed>|null
     */
    public static function findId(string $slugId): ?array
    {
        return self::remember('story-id:'.$slugId, function () use ($slugId): ?array {
            $story = BedtimeStory::query()->visible()->translated()->where('slug_id', $slugId)->first();

            return $story instanceof BedtimeStory && $story->hasTranslation() ? self::detail($story, 'id') : null;
        });
    }

    /** @return Builder<BedtimeStory> */
    public static function query(string $lang = 'en'): Builder
    {
        $q = BedtimeStory::query()->visible();

        return $lang === 'id' ? $q->translated() : $q;
    }

    /**
     * Listing card data in the requested language.
     *
     * @return array<string, mixed>
     */
    public static function card(BedtimeStory $s, string $lang = 'en'): array
    {
        $id = $lang === 'id';
        $hasTitleId = trim((string) $s->title_id) !== '';

        return [
            'id' => $s->id,
            'lang' => $lang,
            // Indonesian title leads on both language pages; the English title rides along as the subtitle.
            'title' => $id || $hasTitleId ? trim((string) $s->title_id) : $s->title,
            'subtitle' => $hasTitleId ? $s->title : null,
            'title_id' => $hasTitleId ? trim((string) $s->title_id) : null,
            'title_en' => $s->title,
            'summary_id' => $s->hasTranslation() ? ($s->summary_id ?: BedtimeStory::deriveSummary((string) $s->body_id)) : null,
            'slug' => $id ? $s->slug_id : $s->slug,
            'author' => $s->author,
            'author_origin' => $id ? ($s->author_origin_id ?: $s->author_origin) : $s->author_origin,
            'adapter' => $s->adapter,
            'language' => $id ? 'id' : $s->language,
            'summary' => $id ? ($s->summary_id ?: BedtimeStory::deriveSummary((string) $s->body_id)) : ($s->summary ?: BedtimeStory::deriveSummary((string) $s->body)),
            'moral' => $id ? $s->moral_id : $s->moral,
            'img' => BedtimeImage::meta($s),
            'published_at' => $s->published_at?->toIso8601String(),
            'updated_at' => $s->updated_at?->toIso8601String(),
            'url' => $id ? (string) $s->urlId() : $s->url(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private static function detail(BedtimeStory $s, string $lang): array
    {
        $id = $lang === 'id';

        return self::card($s, $lang) + [
            'body' => $id ? $s->body_id : $s->body,
            'paragraphs' => $id ? $s->paragraphsId() : $s->paragraphs(),
            'url_en' => $s->url(),
            'url_id' => $s->urlId(),
        ];
    }
}
