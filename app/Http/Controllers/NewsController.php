<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticleComment;
use App\Services\ArticleMeter;
use App\Services\ArticlePoll;
use App\Services\ArticleRedirects;
use App\Services\NewsCache;
use App\Services\NewsImage;
use App\Services\TenantPath;
use App\Support\BadWords;
use App\Support\Infinite;
use App\Support\NewsBody;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class NewsController extends Controller
{
    public function index(Request $request): View|Response
    {
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $noindex = false;
        $popular = $q === '' && $request->query('urut') === 'populer';
        $pg = $q === '' ? self::pageData($request, null) : ['page' => 1, 'pages' => 1];
        $articles = $q === '' && ! $popular ? NewsCache::page(null, $pg['page']) : [];

        if ($popular) {
            $articles = NewsCache::popularPage(null, $pg['page']);
            $noindex = true;
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $articles = Article::query()->visible()
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like))
                ->orderByDesc('published_at')->limit(24)
                ->get(['id', 'topic', 'slug', 'title', 'summary', 'image_path', 'image_alt', 'image_credit', 'image_source_url', 'image_license', 'image_updated_at', 'published_at', 'updated_at'])
                ->map(fn (Article $a): array => ['id' => $a->id, 'topic' => $a->topic, 'slug' => $a->slug, 'title' => $a->title, 'summary' => $a->summary,
                    'img' => NewsImage::meta($a), 'published_at' => $a->published_at?->toIso8601String(), 'url' => $a->url()])->all();
            $noindex = true;
        }

        $inf = $q === '' ? Infinite::data($request, 'news', $pg['page'], $pg['pages']) : null;

        if ($inf !== null && $request->boolean('partial')) {
            return response()->view('clay._inf-frag', ['kind' => 'news', 'articles' => $articles, 'inf' => $inf])->header('X-Robots-Tag', 'noindex');
        }

        return view('clay.berita-index', [
            'inf' => $inf,
            'q' => $q,
            'popular' => $popular,
            'noindex' => $noindex,
            'pagination' => $q === '' ? $pg + ['base' => $popular ? '/berita?urut=populer' : '/berita'] : null,
            'relPrev' => $q === '' && ! $popular ? self::pageUrl('/berita', $pg['page'] - 1, $pg['page'] > 1) : null,
            'relNext' => $q === '' && ! $popular ? self::pageUrl('/berita', $pg['page'] + 1, $pg['page'] < $pg['pages']) : null,
            'metaTitle' => 'Berita Terkini Hari Ini: Politik, Saham, Teknologi'.($pg['page'] > 1 ? ' — Halaman '.$pg['page'] : '').' — Jadidaring',
            'metaDescription' => 'Berita terkini hari ini seputar politik, ekonomi, IHSG & harga emas, game, gempa dan bencana, teknologi, serta kabar baik Indonesia. Setiap berita mencantumkan sumbernya.',
            'canonicalUrl' => 'https://'.TenantPath::host().($popular ? '/berita' : self::pageUrl('/berita', $pg['page'])),
            'topics' => ClayController::TOPICS,
            'articles' => $articles,
        ]);
    }

    /** @return array{page: int, pages: int} */
    private static function pageData(Request $request, ?string $topic): array
    {
        $raw = $request->query('page', '1');
        abort_unless(is_string($raw) && ctype_digit($raw) && (int) $raw >= 1, 404);
        $page = (int) $raw;
        $pages = max(1, (int) ceil(NewsCache::total($topic) / NewsCache::PER_PAGE));
        abort_if($page > $pages, 404);

        return ['page' => $page, 'pages' => $pages];
    }

    private static function pageUrl(string $base, int $page, bool $show = true): ?string
    {
        if (! $show) {
            return null;
        }

        return $page <= 1 ? $base : $base.'?page='.$page;
    }

    /** Visible intro paragraph on page 1 of a topic list (no search, not "populer"). Add a topic here to give it one. */
    public const TOPIC_INTROS = [
        'gaming' => 'Berita gaming terbaru hari ini dari Jadidaring: rilis dan pembaruan game di konsol, PC, dan HP, jadwal banner game gacha, esports, sampai kabar industri game dunia dan Indonesia. Setiap artikel ditulis ringkas dan mencantumkan sumbernya, jadi Anda bisa memeriksanya sendiri.',
        'olahraga' => 'Berita olahraga terbaru hari ini dari Jadidaring: sepak bola Indonesia dan dunia, Timnas Garuda dan Liga 1, bulu tangkis, MotoGP dan Formula 1, sampai prestasi atlet Indonesia di ajang internasional. Setiap artikel ditulis ringkas, menjelaskan konteksnya, dan mencantumkan sumbernya, jadi Anda bisa memeriksanya sendiri.',
    ];

    public function topic(Request $request, string $topik): View|Response
    {
        $topik = strtolower(trim($topik));
        abort_unless(array_key_exists($topik, ClayController::TOPICS), 404);
        $name = ClayController::TOPICS[$topik];
        $base = '/berita/'.$topik;
        $q = trim(mb_substr((string) $request->query('q', ''), 0, 80));
        $popular = $q === '' && $request->query('urut') === 'populer';
        $plain = $q === '' && ! $popular;
        $pg = $q === '' ? self::pageData($request, $topik) : ['page' => 1, 'pages' => 1];
        $articles = $plain ? NewsCache::page($topik, $pg['page']) : [];

        if ($popular) {
            $articles = NewsCache::popularPage($topik, $pg['page']);
        }

        if ($q !== '') {
            $like = '%'.addcslashes($q, '%_\\').'%';
            $articles = Article::query()->visible()->where('topic', $topik)
                ->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('summary', 'like', $like))
                ->orderByDesc('published_at')->limit(24)
                ->get(['id', 'topic', 'slug', 'title', 'summary', 'image_path', 'image_alt', 'image_credit', 'image_source_url', 'image_license', 'image_updated_at', 'published_at', 'updated_at'])
                ->map(fn (Article $a): array => ['id' => $a->id, 'topic' => $a->topic, 'slug' => $a->slug, 'title' => $a->title, 'summary' => $a->summary,
                    'img' => NewsImage::meta($a), 'published_at' => $a->published_at?->toIso8601String(), 'url' => $a->url()])->all();
        }

        $inf = $q === '' ? Infinite::data($request, 'news', $pg['page'], $pg['pages']) : null;

        if ($inf !== null && $request->boolean('partial')) {
            return response()->view('clay._inf-frag', ['kind' => 'news', 'articles' => $articles, 'inf' => $inf])->header('X-Robots-Tag', 'noindex');
        }

        $intro = $plain && $pg['page'] === 1 ? (self::TOPIC_INTROS[$topik] ?? null) : null;
        // A topic with no articles yet (a new topic) stays out of search, and shows the latest news instead of a blank list.
        $empty = $plain && $articles === [] && NewsCache::total($topik) === 0;
        $host = 'https://'.TenantPath::host();

        return view('clay.berita-topik', [
            'intro' => $intro,
            // Featured links under the intro: most-read in this topic (GA, 7 days), newest first without GA data.
            'featured' => $intro === null || $empty ? [] : array_slice(NewsCache::popularPage($topik, 1), 0, 4),
            'emptyTopic' => $empty,
            'latestOther' => $empty ? array_slice(NewsCache::page(null, 1), 0, 6) : [],
            'breadcrumbLd' => ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $host.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Berita', 'item' => $host.'/berita'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $name, 'item' => $host.$base],
            ]],
            'inf' => $inf,
            'q' => $q,
            'popular' => $popular,
            'noindex' => ! $plain || $empty,
            'noindexFollow' => $empty,
            'pagination' => $q === '' ? $pg + ['base' => $popular ? $base.'?urut=populer' : $base] : null,
            'relPrev' => $plain ? self::pageUrl($base, $pg['page'] - 1, $pg['page'] > 1) : null,
            'relNext' => $plain ? self::pageUrl($base, $pg['page'] + 1, $pg['page'] < $pg['pages']) : null,
            'metaTitle' => 'Berita '.$name.' Terbaru Hari Ini'.($pg['page'] > 1 ? ' — Halaman '.$pg['page'] : '').' — Jadidaring',
            'metaDescription' => $topik === 'sosmed'
                ? 'Tren sosial media hari ini: apa yang sedang ramai dan viral di media sosial Indonesia dan dunia, dirangkum ringkas dengan sumber yang bisa diperiksa.'
                : ($topik === 'kriminal'
                    ? 'Berita kriminal dan hukum terbaru hari ini: kasus perundungan, kekerasan, penipuan, korupsi, hingga putusan pengadilan, ditulis ringkas dengan sumber yang bisa diperiksa.'
                    : ($topik === 'olahraga'
                    ? 'Berita olahraga terbaru hari ini: sepak bola, Timnas Indonesia, Liga 1, bulu tangkis, MotoGP, dan Formula 1, ditulis ringkas dengan sumber yang bisa diperiksa.'
                    : ($topik === 'ekonomi'
                    ? 'Berita ekonomi terbaru hari ini: UMR dan UMP, harga sembako dan BBM, pajak, inflasi, dan lapangan kerja, ditulis ringkas dengan sumber yang bisa diperiksa.'
                        : 'Berita '.$name.' terbaru hari ini di Jadidaring, ditulis ringkas dengan sumber yang bisa diperiksa.'))),
            'canonicalUrl' => 'https://'.TenantPath::host().self::pageUrl($base, $pg['page']),
            'currentTopic' => $topik,
            'topicName' => $name,
            'topics' => ClayController::TOPICS,
            'articles' => $articles,
        ]);
    }

    public function show(string $topik, string $slug): View|RedirectResponse|Response
    {
        $data = NewsCache::remember('article:'.$slug, function () use ($slug): ?array {
            $article = Article::query()->visible()->where('slug', $slug)->first();

            if (! $article instanceof Article) {
                return null;
            }

            return [
                'id' => $article->id, 'topic' => $article->topic, 'slug' => $article->slug, 'title' => $article->title,
                'summary' => $article->summary, 'img' => NewsImage::meta($article), 'sources' => $article->sources,
                'meta_description' => $article->meta_description, 'faq' => self::faqItems($article->faq),
                'published_at' => $article->published_at?->toIso8601String(),
                'updated_at' => $article->updated_at?->toIso8601String(),
                'paragraphs' => self::paragraphs((string) $article->body),
                'poll' => ArticlePoll::resolve($article->topic, $article->title, $article->poll_question, $article->poll_options),
                'social' => ArticlePoll::socialPosts($article->id),
                'meter' => ArticleMeter::present($article),
                'words' => $article->word_count ?? Article::countWords((string) $article->body),
            ];
        });

        if ($data === null) {
            // Old slug-fix rows and article-to-article redirects (App\Services\ArticleRedirects), always one hop to the final article.
            $target = ArticleRedirects::targetForSlug($slug);

            if ($target instanceof Article) {
                return redirect($target->url(), 301);
            }
        }

        abort_if($data === null || ! array_key_exists($data['topic'], ClayController::TOPICS), 404);

        if ($data['topic'] !== strtolower($topik)) {
            return redirect('/berita/'.$data['topic'].'/'.$data['slug'], 301);
        }

        $url = 'https://'.TenantPath::host().'/berita/'.$data['topic'].'/'.$data['slug'];
        $wita = fn (?string $iso): ?string => $iso === null ? null : Carbon::parse($iso)->setTimezone('Asia/Makassar')->toIso8601String();
        $base = 'https://'.TenantPath::host();
        $topicName = ClayController::TOPICS[$data['topic']];
        $faq = $data['faq'] ?? [];
        // Thin articles stay readable but are kept out of search (and therefore out of AdSense review): noindex, follow.
        $thin = Article::isThinCount($data['words'] ?? Article::countWords(implode("\n\n", $data['paragraphs'] ?? [])));

        $response = response()->view('clay.berita-artikel', [
            'noindex' => $thin,
            'noindexFollow' => true,
            'publishedWita' => $wita($data['published_at']),
            'modifiedWita' => $wita($data['updated_at']),
            'breadcrumbLd' => ['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Beranda', 'item' => $base.'/'],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Berita', 'item' => $base.'/berita'],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $topicName, 'item' => $base.'/berita/'.$data['topic']],
                ['@type' => 'ListItem', 'position' => 4, 'name' => $data['title'], 'item' => $url],
            ]],
            'faq' => $faq,
            'faqLd' => $faq === [] ? null : self::faqLd($faq, $url),
            'metaTitle' => $data['title'].' — Jadidaring',
            'metaDescription' => ($data['meta_description'] ?? null) ?: $data['summary'],
            'canonicalUrl' => $url,
            'ogType' => 'article',
            'ogImage' => NewsImage::absolute($data['id'], 1200, $data['img']['v']),
            'ogImageAlt' => $data['img']['alt'],
            'lastModified' => $data['updated_at'],
            'article' => $data,
            'topicName' => ClayController::TOPICS[$data['topic']],
            'jsonLd' => self::articleLd($data, $url, $wita, $topicName),
        ])->header('Last-Modified', Carbon::parse($data['updated_at'])->toRfc7231String())
            ->header('X-No-Public-Cache', '1');

        return $thin ? $response->header('X-Robots-Tag', 'noindex, follow') : $response;
    }

    /**
     * Clean FAQ pairs from the article column: both question and answer non-empty, at most 8.
     *
     * @return list<array{q: string, a: string}>
     */
    public static function faqItems(mixed $faq): array
    {
        $items = [];

        foreach (is_array($faq) ? $faq : [] as $i) {
            $q = is_array($i) ? trim((string) ($i['q'] ?? '')) : '';
            $a = is_array($i) ? trim((string) ($i['a'] ?? '')) : '';

            if ($q !== '' && $a !== '') {
                $items[] = ['q' => $q, 'a' => $a];
            }
        }

        return array_slice($items, 0, 8);
    }

    /**
     * FAQPage JSON-LD. Only output next to the visible FAQ block that shows the same Q&A.
     *
     * @param  list<array{q: string, a: string}>  $faq
     * @return array<string, mixed>
     */
    public static function faqLd(array $faq, string $url): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            '@id' => $url.'#faq',
            'url' => $url,
            'inLanguage' => 'id-ID',
            'mainEntity' => array_map(fn (array $i): array => [
                '@type' => 'Question', 'name' => $i['q'],
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => $i['a']],
            ], $faq),
        ];
    }

    /** @return array<string, mixed> */
    public static function publisher(): array
    {
        return Seo::publisher();
    }

    /**
     * NewsArticle for answer engines: speakable parts (headline, lead, "Poin penting" when the body has it),
     * the real cited sources, section/keywords and word count of what is actually on the page.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function articleLd(array $data, string $url, callable $wita, string $topicName): array
    {
        $bodyHtml = NewsBody::render($data['paragraphs']);
        $hasKeyPoints = str_contains($bodyHtml, 'class="news-keypoints"');
        $sources = array_values(array_filter((array) $data['sources'], fn ($s): bool => is_array($s) && ! empty($s['url'])));

        return [
            '@context' => 'https://schema.org',
            '@type' => 'NewsArticle',
            '@id' => $url.'#article',
            'headline' => $data['title'],
            'description' => $data['summary'],
            'url' => $url,
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url],
            'datePublished' => $wita($data['published_at']),
            'dateModified' => $wita($data['updated_at']),
            'isAccessibleForFree' => true,
            'image' => [['@type' => 'ImageObject', 'url' => NewsImage::absolute($data['id'], 1200, $data['img']['v']), 'width' => 1200, 'height' => 630]],
            'articleSection' => $topicName,
            'keywords' => [$topicName, 'Berita '.$topicName, 'berita terkini', 'Indonesia'],
            'about' => ['@type' => 'Thing', 'name' => $topicName],
            'inLanguage' => 'id-ID',
            'wordCount' => Seo::wordCount($data['summary'].' '.$bodyHtml),
            'author' => Seo::newsDesk(),
            'publisher' => Seo::publisher(),
            'isPartOf' => ['@id' => Seo::siteId()],
            'speakable' => ['@type' => 'SpeakableSpecification', 'cssSelector' => array_values(array_filter([
                '.news-article h1', '.news-lead', $hasKeyPoints ? '.news-keypoints' : null,
            ]))],
            'citation' => array_map(fn (array $s): array => array_filter([
                '@type' => 'CreativeWork', 'url' => (string) $s['url'], 'name' => isset($s['title']) ? (string) $s['title'] : null,
                'publisher' => ! empty($s['domain']) ? ['@type' => 'Organization', 'name' => (string) $s['domain']] : null,
            ]), $sources),
        ];
    }

    public function comments(string $topik, string $slug): JsonResponse
    {
        $article = $this->articleFor($slug);

        $local = ArticleComment::query()
            ->with('user:id,username,name')
            ->where('article_id', $article->id)->where('is_hidden', false)
            ->orderByDesc('id')->limit(50)->get()
            ->map(fn (ArticleComment $c): array => [
                'id' => $c->id,
                'user' => $c->user?->username ?? $c->user?->name ?? 'anon',
                'body' => $c->body,
                'at' => $c->created_at?->toIso8601String(),
                'source' => null,
            ]);

        $sourced = collect(ArticlePoll::socialPosts($article->id))->map(fn (array $p): array => [
            'id' => null,
            'user' => $p['name'],
            'body' => $p['excerpt'] ?? '',
            'at' => $p['at'],
            'source' => [
                'platform' => $p['platform'],
                'label' => $p['platform_label'],
                'url' => $p['url'],
            ],
        ]);

        $comments = $local->concat($sourced)
            ->sortByDesc(fn (array $c): int => ! empty($c['at']) ? Carbon::parse($c['at'])->getTimestamp() : 0)
            ->values();

        return response()->json(['comments' => $comments])->header('Cache-Control', 'no-store');
    }

    public function postComment(Request $request, string $topik, string $slug): JsonResponse
    {
        $article = $this->articleFor($slug);
        $user = $request->user();

        $key = 'comment:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return response()->json(['message' => 'Terlalu cepat. Coba lagi sebentar lagi.'], 429);
        }

        $data = $request->validate(['body' => ['required', 'string', 'min:2', 'max:1000']]);
        $body = trim(strip_tags($data['body']));

        if ($body === '' || preg_match_all('#https?://|www\.#i', $body) > 2) {
            return response()->json(['message' => 'Komentar tidak valid (maksimal 2 tautan).'], 422);
        }

        RateLimiter::hit($key, 60);

        $comment = ArticleComment::query()->create(['article_id' => $article->id, 'user_id' => $user->id, 'body' => BadWords::clean(Str::limit($body, 1000, ''))]);

        return response()->json(['comment' => [
            'id' => $comment->id, 'user' => $user->username ?? $user->name, 'body' => $comment->body, 'at' => $comment->created_at?->toIso8601String(),
        ]], 201);
    }

    private function articleFor(string $slug): Article
    {
        return Article::query()->visible()->where('slug', $slug)->firstOrFail();
    }

    /** @return list<string> */
    private static function paragraphs(string $body): array
    {
        $parts = array_values(array_filter(array_map('trim', preg_split('/\\R{2,}/', $body) ?: [])));

        // Bodies written with single line breaks still get one paragraph per line.
        if (count($parts) <= 1) {
            $parts = array_values(array_filter(array_map('trim', preg_split('/\\R/', $body) ?: [])));
        }

        return $parts;
    }
}
