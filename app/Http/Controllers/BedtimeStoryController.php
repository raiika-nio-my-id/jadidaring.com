<?php

namespace App\Http\Controllers;

use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use App\Services\BedtimeImage;
use App\Services\TenantPath;
use App\Support\Infinite;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class BedtimeStoryController extends Controller
{
    public const LIST_EN = '/bed-time-stories';

    public const LIST_ID = '/id/dongeng';

    public function index(Request $request): View|Response
    {
        return $this->listing($request, 'en');
    }

    public function indexId(Request $request): View|Response
    {
        return $this->listing($request, 'id');
    }

    public function show(string $slug): View|Response
    {
        return $this->detail(BedtimeCache::find($slug), 'en');
    }

    public function showId(string $slug): View|Response
    {
        return $this->detail(BedtimeCache::findId($slug), 'id');
    }

    private function listing(Request $request, string $lang): View|Response
    {
        $isId = $lang === 'id';
        $path = $isId ? self::LIST_ID : self::LIST_EN;
        $page = Infinite::page($request);
        $total = BedtimeCache::total($lang);
        abort_if($isId && $total === 0, 404);
        $pages = max(1, (int) ceil($total / BedtimeCache::PER_PAGE));
        abort_if($page > $pages, 404);

        $stories = BedtimeCache::page($page, BedtimeCache::PER_PAGE, $lang);
        $inf = Infinite::data($request, 'bedtime', $page, $pages);

        if ($request->boolean('partial')) {
            return response()
                ->view('clay._inf-frag', ['kind' => 'bedtime', 'stories' => $stories, 'inf' => $inf])
                ->header('X-Robots-Tag', 'noindex');
        }

        $base = 'https://'.TenantPath::host();
        $canonical = $base.($page <= 1 ? $path : $path.'?page='.$page);
        $title = $isId ? 'Dongeng Pengantar Tidur' : 'Bed Time Stories';
        $description = $isId
            ? 'Dongeng dan fabel klasik dari penulis aslinya dalam bahasa Indonesia, diceritakan ulang oleh Dongeng Anak Kecil di Jadidaring.'
            : 'Classic bedtime tales and fables from their original authors, retold in English by Dongeng Anak Kecil on Jadidaring.';

        // Language alternates only on page 1, and only when the Indonesian listing has stories.
        $hasId = BedtimeCache::total('id') > 0;
        $hreflangs = $page <= 1 && $hasId ? self::hreflangs($base.self::LIST_EN, $base.self::LIST_ID) : null;

        $collectionLd = [
            '@context' => 'https://schema.org',
            '@type' => 'CollectionPage',
            'name' => $isId ? 'Dongeng Pengantar Tidur (Bed Time Stories)' : 'Bed Time Stories',
            'description' => $description,
            'inLanguage' => $lang,
            'url' => $canonical,
            'mainEntity' => [
                '@type' => 'ItemList',
                'itemListElement' => array_map(function (array $s, int $i) use ($base, $isId): array {
                    return [
                        '@type' => 'ListItem',
                        'position' => $i + 1,
                        'name' => $isId ? $s['title'] : $s['title_en'],
                        'url' => $base.$s['url'],
                    ];
                }, $stories, array_keys($stories)),
            ],
        ];

        return view('clay.bedtime-index', [
            'inf' => $inf,
            'stories' => $stories,
            'lang' => $lang,
            'listTitle' => $title,
            'langSwitch' => $hasId ? ['en' => self::LIST_EN, 'id' => self::LIST_ID, 'current' => $lang] : null,
            'pagination' => ['page' => $page, 'pages' => $pages, 'base' => $path],
            'relPrev' => $inf['prev'],
            'relNext' => $inf['next'],
            'metaTitle' => $title.($page > 1 ? ($isId ? ' — Halaman ' : ' — Page ').$page : '').' — Jadidaring',
            'metaDescription' => $description,
            'canonicalUrl' => $canonical,
            'hreflangs' => $hreflangs,
            'htmlLang' => $lang,
            'uiLang' => $lang,
            'collectionLd' => $collectionLd,
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $story
     */
    private function detail(?array $story, string $lang): View|Response
    {
        abort_if($story === null, 404);

        $pub = Carbon::parse($story['published_at']);
        abort_if($pub->isFuture(), 404);

        $isId = $lang === 'id';
        $base = 'https://'.TenantPath::host();
        $url = $base.$story['url'];
        $listPath = $isId ? self::LIST_ID : self::LIST_EN;
        $wita = fn (?string $iso): ?string => $iso === null ? null : Carbon::parse($iso)->setTimezone('Asia/Makassar')->toIso8601String();
        $card = fn (BedtimeStory $s): array => BedtimeCache::card($s, $lang);
        $neighbours = BedtimeCache::query($lang);

        $others = (clone $neighbours)
            ->where('id', '!=', $story['id'])
            ->orderByDesc('published_at')
            ->limit(3)
            ->get()
            ->map($card)->all();

        $pubLocal = $pub->copy()->setTimezone((string) config('app.timezone'));

        $prev = (clone $neighbours)->where('published_at', '<', $pubLocal)->orderByDesc('published_at')->first();
        $next = (clone $neighbours)->where('published_at', '>', $pubLocal)->orderBy('published_at')->first();

        $lang = $isId ? 'id' : Seo::language(strip_tags((string) ($story['body'] ?? '')), $story['language'] ?? null);
        $hasPair = ! empty($story['url_id']);
        $enUrl = $base.$story['url_en'];
        $idUrl = $hasPair ? $base.$story['url_id'] : null;

        $jsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'ShortStory',
            '@id' => $url.'#story',
            'headline' => $story['title'],
            'name' => $story['title'],
            'description' => $story['summary'],
            'inLanguage' => $lang,
            'genre' => 'Bedtime Story',
            'audience' => ['@type' => 'PeopleAudience', 'audienceType' => $isId ? 'Anak-anak dan keluarga' : 'Children and families', 'suggestedMinAge' => 3],
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'datePublished' => $wita($story['published_at']),
            'dateModified' => $wita($story['updated_at']),
            'isAccessibleForFree' => true,
            'wordCount' => Seo::wordCount((string) ($story['body'] ?? '')),
            'author' => [
                '@type' => 'Person',
                'name' => $story['author'],
            ],
            'image' => [
                [
                    '@type' => 'ImageObject',
                    'url' => BedtimeImage::absolute($story['id'], 1200, $story['img']['v']),
                    'width' => 1200,
                    'height' => 630,
                ],
            ],
            'publisher' => Seo::publisher(),
            'isPartOf' => ['@type' => 'CollectionPage', '@id' => $base.$listPath, 'name' => $isId ? 'Dongeng Pengantar Tidur' : 'Bed Time Stories'],
            'speakable' => ['@type' => 'SpeakableSpecification', 'cssSelector' => ['.bedtime-article h1', '.bedtime-body > p:first-child']],
        ];

        if (! empty($story['subtitle'])) {
            $jsonLd['alternativeHeadline'] = $story['subtitle'];
        }

        if ($isId) {
            $jsonLd['translationOfWork'] = ['@type' => 'ShortStory', '@id' => $enUrl.'#story', 'name' => $story['title_en'], 'inLanguage' => 'en'];
        } elseif ($hasPair) {
            $jsonLd['workTranslation'] = ['@type' => 'ShortStory', '@id' => $idUrl.'#story', 'inLanguage' => 'id'];
        }

        if (! empty($story['adapter'])) {
            $jsonLd['creditText'] = ($isId ? 'Diceritakan ulang oleh ' : 'Retold by ').$story['adapter'];
            $jsonLd['isBasedOn'] = ['@type' => 'CreativeWork', 'name' => $story['title_en'], 'author' => ['@type' => 'Person', 'name' => $story['author']]];
            $jsonLd['contributor'] = ['@type' => 'Person', 'name' => $story['adapter']];
        }

        $breadcrumbLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => $isId ? 'Beranda' : 'Home', 'item' => $base.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => $isId ? 'Dongeng Pengantar Tidur' : 'Bed Time Stories', 'item' => $base.$listPath],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $story['title'], 'item' => $url],
            ],
        ];

        [$metaTitle, $metaDescription] = self::storyMeta($story, $isId);

        return response()->view('clay.bedtime-show', [
            'story' => $story,
            'isId' => $isId,
            'listPath' => $listPath,
            'langSwitch' => $hasPair ? ['en' => $story['url_en'], 'id' => $story['url_id'], 'current' => $isId ? 'id' : 'en'] : null,
            'others' => $others,
            'prev' => $prev ? $card($prev) : null,
            'next' => $next ? $card($next) : null,
            'publishedWita' => $wita($story['published_at']),
            'modifiedWita' => $wita($story['updated_at']),
            'metaTitle' => $metaTitle,
            'metaDescription' => $metaDescription,
            'ttsOnSubtitle' => ! $isId && ! empty($story['title_id']),
            'canonicalUrl' => $url,
            'hreflangs' => $hasPair ? self::hreflangs($enUrl, (string) $idUrl) : ['en' => $enUrl, 'x-default' => $enUrl],
            'htmlLang' => $lang,
            'uiLang' => $isId ? 'id' : 'en',
            'ogType' => 'article',
            'ogLocale' => $isId ? 'id_ID' : 'en_US',
            'ogImage' => BedtimeImage::absolute($story['id'], 1200, $story['img']['v']),
            'ogImageAlt' => $story['img']['alt'],
            'jsonLd' => $jsonLd,
            'breadcrumbLd' => $breadcrumbLd,
            'storyLang' => $lang,
        ])->header('Last-Modified', Carbon::parse($story['updated_at'])->toRfc7231String());
    }

    /**
     * <title> and meta description of a story page. Both language pages lead with the Indonesian title and
     * keep the English one next to it, but stay distinct: the Indonesian page describes the Indonesian text,
     * the English page says it is the English text. Stories without an Indonesian title keep the old wording.
     *
     * @param  array<string, mixed>  $story
     * @return array{0: string, 1: string}
     */
    private static function storyMeta(array $story, bool $isId): array
    {
        $titleId = (string) ($story['title_id'] ?? '');

        if ($titleId === '') {
            return [$story['title'].' — Bed Time Stories — Jadidaring', (string) $story['summary']];
        }

        if ($isId) {
            return [$titleId.': '.$story['title_en'].Seo::TITLE_SUFFIX, Seo::description((string) $story['summary'])];
        }

        $intro = 'Baca '.$titleId.' ('.$story['title_en'].') dalam bahasa Inggris, karya '.$story['author'].'.';
        $summaryId = (string) ($story['summary_id'] ?? '');

        return [
            $titleId.': '.$story['title_en'].' (English)'.Seo::TITLE_SUFFIX,
            Seo::description($summaryId !== '' ? $intro.' '.$summaryId : $intro.' Diceritakan ulang oleh '.($story['adapter'] ?: 'Dongeng Anak Kecil').'.'),
        ];
    }

    /**
     * @return array<string, string>
     */
    private static function hreflangs(string $en, string $id): array
    {
        return ['en' => $en, 'id' => $id, 'x-default' => $en];
    }

    public function image(Request $request, int $id, int $width): BinaryFileResponse
    {
        $story = BedtimeStory::query()->visible()->findOrFail($id);
        $file = BedtimeImage::file($story, $width);
        abort_if($file === null || ! is_file($file), 404);

        $response = new BinaryFileResponse($file, 200, [
            'Content-Type' => 'image/webp',
            'X-Content-Type-Options' => 'nosniff',
        ]);
        $response->setAutoEtag()->setAutoLastModified();
        $response->headers->set('Cache-Control', 'public, max-age=2592000, s-maxage=2592000, stale-while-revalidate=86400');
        $response->isNotModified($request);

        return $response;
    }
}
