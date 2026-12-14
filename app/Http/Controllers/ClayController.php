<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\BedtimeStory;
use App\Models\CompanyProfile;
use App\Services\GameHubCatalog;
use App\Services\GitGames;
use App\Services\NewsCache;
use App\Services\PopularStats;
use App\Services\TenantPath;
use App\Support\AdSense;
use App\Support\Infinite;
use App\Support\Seo;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

class ClayController extends Controller
{
    /**
     * @var array<string, string>
     */
    /** Cards per infinite-scroll batch on /game. */
    public const GAMES_PER_PAGE = 9;

    public const TOPICS = [
        'politik' => 'Politik',
        'gaming' => 'Gaming',
        'saham' => 'Saham',
        'ekonomi' => 'Ekonomi',
        'indonesia' => 'Indonesia',
        'musibah' => 'Musibah',
        'teknologi' => 'Teknologi',
        'olahraga' => 'Olahraga',
        'sosmed' => 'Tren Sosial Media',
        'kriminal' => 'Kriminal & Hukum',
    ];

    public function home(Request $request): View
    {
        $profiles = CompanyProfile::query()
            ->live()
            ->games()
            ->listed()
            ->with('user:id,name')
            ->where('company_profiles.subdomain', '!=', 'gamehub')
            ->orderByDesc('company_profiles.is_pinned')
            ->orderByDesc('company_profiles.created_at')
            ->orderByDesc('company_profiles.id')
            ->get();

        $views = PopularStats::gameViews();
        $pinned = $profiles->filter(fn (CompanyProfile $p): bool => (bool) $p->is_pinned);
        $rest = $profiles->reject(fn (CompanyProfile $p): bool => (bool) $p->is_pinned);
        $profiles = collect([...$pinned, ...PopularStats::rank($rest, fn (CompanyProfile $p): string => $p->subdomain, $views)])->take(6);

        $games = $this->formatGames($profiles);

        return view('clay.home', [
            'metaTitle' => 'Jadidaring: Berita Terkini Hari Ini & Game Gratis Online',
            'metaDescription' => 'Main game gratis online tanpa unduh, baca berita terkini hari ini: politik, saham & harga emas, gempa, teknologi, dan kabar baik Indonesia.',
            'canonicalUrl' => 'https://'.TenantPath::host().'/',
            'ogImage' => 'https://'.TenantPath::host().'/og-home-v2.webp?v=2',
            'ogImageType' => 'image/webp',
            'ogImageAlt' => 'Jadidaring: game web gratis, berita, dan komunitas Indonesia',
            'games' => $games,
            'articles' => NewsCache::latest(null, 11),
        ]);
    }

    public function notifications(): View
    {
        return view('clay.notifikasi', [
            'metaTitle' => 'Atur notifikasi',
            'metaDescription' => 'Atur notifikasi berita dan dongeng Jadidaring di perangkat ini. Jam 21.00–07.00 (jam HP kamu) masuk tanpa suara.',
            'canonicalUrl' => 'https://'.TenantPath::host().'/notifikasi',
        ]);
    }

    public function game(Request $request): View|Response
    {
        $sort = strtolower((string) $request->query('sort', 'views'));

        if (! in_array($sort, ['views', 'new', 'az'], true)) {
            $sort = 'views';
        }

        $query = CompanyProfile::query()
            ->live()
            ->games()
            ->listed()
            ->with('user:id,name')
            ->where('company_profiles.subdomain', '!=', 'gamehub');

        if ($sort === 'views') {
            $query->orderByDesc('company_profiles.created_at')
                ->orderByDesc('company_profiles.id');
        } elseif ($sort === 'az') {
            $query->orderBy('company_profiles.subdomain');
        } else {
            $query->orderByDesc('company_profiles.created_at')
                ->orderByDesc('company_profiles.id');
        }

        $profiles = $query->get();

        if ($sort === 'views') {
            $profiles = collect(PopularStats::rank($profiles, fn (CompanyProfile $p): string => $p->subdomain, PopularStats::gameViews()));
        }

        // Pinned games (config games.pinned) always lead, in config order; search below keeps that order among matches.
        $pinned = array_map('strtolower', (array) config('games.pinned', []));
        $profiles = $profiles->values()
            ->sortBy(function (CompanyProfile $p, int $i) use ($pinned): array {
                $at = array_search(strtolower($p->subdomain), $pinned, true);

                return [$at === false ? 1 : 0, $at === false ? $i : $at];
            })
            ->values();

        $q = trim(mb_substr((string) $request->query('q', ''), 0, 60));
        $cards = null;
        if ($q !== '') {
            $words = preg_split('/\s+/u', mb_strtolower($q), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            $cards = $this->formatGames($profiles)->filter(function (array $g) use ($words): bool {
                $hay = mb_strtolower($g['title'].' '.$g['description'].' '.$g['subdomain']);
                foreach ($words as $w) {
                    if (! str_contains($hay, $w)) {
                        return false;
                    }
                }

                return true;
            })->values();
        }

        $total = $cards !== null ? $cards->count() : $profiles->count();
        $pages = max(1, (int) ceil($total / self::GAMES_PER_PAGE));
        $page = Infinite::page($request);
        abort_if($page > $pages, 404);
        $games = $cards !== null
            ? $cards->slice(($page - 1) * self::GAMES_PER_PAGE, self::GAMES_PER_PAGE)->values()
            : $this->formatGames($profiles->slice(($page - 1) * self::GAMES_PER_PAGE, self::GAMES_PER_PAGE)->values());
        $games = $games->map(fn (array $g): array => $g + ['pinned' => in_array($g['subdomain'], $pinned, true)]);
        $inf = Infinite::data($request, 'game', $page, $pages);

        if ($request->boolean('partial')) {
            return response()->view('clay._inf-frag', ['kind' => 'game', 'games' => $games, 'sort' => $sort, 'inf' => $inf])->header('X-Robots-Tag', 'noindex');
        }

        return view('clay.game-index', [
            'inf' => $inf,
            'relPrev' => $inf['prev'],
            'relNext' => $inf['next'],
            'metaTitle' => 'Game Gratis Online Tanpa Unduh — Jadidaring',
            'metaDescription' => 'Main game online gratis di HP atau laptop tanpa instalasi. Game multiplayer dan game santai karya kreator Indonesia, langsung dari peramban.',
            'canonicalUrl' => 'https://'.TenantPath::host().'/game'.($page > 1 && $q === '' ? '?page='.$page : ''),
            'ogImage' => 'https://'.TenantPath::host().'/og-gamehub.jpg',
            'ogImageType' => 'image/jpeg',
            'ogImageAlt' => 'Jadidaring Game: game web gratis yang bisa dimainkan langsung dari peramban',
            'noindex' => $q !== '',
            'games' => $games,
            'sort' => $sort,
            'q' => $q,
            'total' => $total,
        ]);
    }

    public function komunitas(Request $request): View
    {
        return view('clay.komunitas', [
            'metaTitle' => 'Komunitas — Jadidaring',
            'metaDescription' => 'Ruang komunitas pemain game dan pembaca berita Jadidaring di Indonesia.',
            'canonicalUrl' => 'https://'.TenantPath::host().'/komunitas',
        ]);
    }

    public function terms(Request $request): View
    {
        return view('clay.terms', [
            'metaTitle' => 'Syarat & Ketentuan — Jadidaring',
            'metaDescription' => 'Syarat dan ketentuan penggunaan Jadidaring: akun, konten pengguna, larangan, berita, iklan, penafian, dan batasan tanggung jawab.',
            'canonicalUrl' => 'https://'.TenantPath::host().'/syarat-ketentuan',
        ]);
    }

    /** Crawlers that search and answer engines use to index and cite pages; named so the intent is explicit. */
    public const ROBOTS_NAMED_BOTS = [
        'Googlebot', 'Bingbot', 'Applebot', 'DuckDuckBot',
        'OAI-SearchBot', 'ChatGPT-User', 'GPTBot',
        'PerplexityBot', 'Perplexity-User',
        'ClaudeBot', 'Claude-SearchBot', 'Claude-User',
        'Google-Extended', 'Applebot-Extended',
    ];

    public function robots(Request $request): Response
    {
        $host = 'https://'.TenantPath::host();
        // Private, per-visitor and search-result URLs stay out of every index; search pages are also noindex.
        $rules = "Allow: /\n"
            ."Disallow: /api/\n"
            ."Disallow: /*/api/\n"
            ."Disallow: /game/*/api/\n"
            ."Disallow: /_boost/\n"
            ."Disallow: /admin\n"
            ."Disallow: /panel\n"
            ."Disallow: /akun\n"
            ."Disallow: /pesan\n"
            ."Disallow: /masuk\n"
            ."Disallow: /daftar\n"
            ."Disallow: /keluar\n"
            ."Disallow: /lupa-password\n"
            ."Disallow: /reset-password\n"
            ."Disallow: /*?q=\n"
            ."Disallow: /*&q=\n"
            ."Disallow: /*?*partial=\n";

        $named = implode('', array_map(fn (string $bot): string => 'User-agent: '.$bot."\n", self::ROBOTS_NAMED_BOTS));

        $content = "# Jadidaring (Jaring / Jadi Daring): berita, game browser gratis, Bed Time Stories.\n"
            ."# Search and AI answer engines are welcome to index and cite public pages. Summary for LLMs: {$host}/llms.txt\n\n"
            .$named.$rules."\n"
            // Google's ad crawlers (AdSense ad matching, ad quality) get their own explicit group: AdsBot ignores "*".
            ."User-agent: Mediapartners-Google\nUser-agent: AdsBot-Google\nUser-agent: AdsBot-Google-Mobile\n".$rules."\n"
            ."User-agent: *\n".$rules."\n"
            ."Sitemap: {$host}/sitemap.xml\n"
            ."Sitemap: {$host}/news-sitemap.xml\n";

        return response($content, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    /** IAB ads.txt for Google AdSense: served only when ADSENSE_PUB_ID holds a real ca-pub id, otherwise a plain 404. */
    public function adsTxt(): Response
    {
        $body = AdSense::adsTxt();

        if ($body === null) {
            return response("Not Found\n", 404, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'no-store']);
        }

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Cache-Control' => 'public, max-age=300',
        ]);
    }

    /** llms.txt (https://llmstxt.org): a Markdown map of the site for LLMs and AI search, rebuilt at most every 20 minutes. */
    public function llms(Request $request): Response
    {
        $host = 'https://'.TenantPath::host();
        $body = Cache::remember('llms-txt:v1:'.TenantPath::host(), now()->addMinutes(20), fn (): string => $this->llmsBody($host));

        return response($body, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
        ]);
    }

    private function llmsBody(string $host): string
    {
        $line = fn (string $text): string => trim((string) preg_replace('/\s+/u', ' ', $text));
        $abs = fn (string $url): string => str_starts_with($url, '/') ? $host.$url : $url;

        $pinned = array_map('strtolower', (array) config('games.pinned', []));
        $profiles = CompanyProfile::query()->live()->games()->listed()
            ->where('company_profiles.subdomain', '!=', 'gamehub')->orderBy('company_profiles.subdomain')->get();
        $games = $this->formatGames($profiles)
            ->sortBy(fn (array $g): array => [in_array($g['subdomain'], $pinned, true) ? array_search($g['subdomain'], $pinned, true) : 99, $g['subdomain']])
            ->values();
        $gameCount = $games->count();

        $out = "# Jadidaring\n\n"
            ."> Jadidaring (juga disebut Jaring atau Jadi Daring) adalah platform Indonesia di {$host} untuk berita terkini berbahasa Indonesia, "
            ."{$gameCount} game browser gratis tanpa unduh, dongeng pengantar tidur (Bed Time Stories), dan komunitas. "
            ."English: Jadidaring is an Indonesian site with daily news summaries, free browser games, classic bedtime stories and a community.\n\n"
            .'Berita ditulis ringkas dengan bantuan AI dari laporan media lain dan setiap artikel mencantumkan daftar sumbernya di bagian "Sumber". '
            ."Saat mengutip, sebut \"Jadidaring\" dan tautkan URL kanonis artikelnya. Semua game bisa dimainkan gratis langsung di peramban (HP atau laptop).\n\n"
            ."## Bagian utama\n\n"
            ."- [Beranda]({$host}/): ringkasan berita terbaru, game pilihan, dan komunitas\n"
            ."- [Berita]({$host}/berita): berita terkini Indonesia, diperbarui setiap hari\n"
            ."- [Game]({$host}/game): katalog game browser gratis tanpa instalasi\n"
            ."- [Bed Time Stories]({$host}/bed-time-stories): dongeng klasik pengantar tidur dari penulis aslinya\n"
            ."- [Komunitas]({$host}/komunitas): profil dan curhatan anggota\n\n"
            ."## Topik berita\n\n";

        foreach (self::TOPICS as $slug => $name) {
            $out .= "- [{$name}]({$host}/berita/{$slug})\n";
        }

        $out .= "\n## Berita terbaru\n\n";
        $thinIds = Article::thinVisibleIds();
        foreach (array_slice(array_filter(NewsCache::latest(null, 25), fn (array $a): bool => ! isset($thinIds[$a['id']])), 0, 15) as $a) {
            $out .= '- ['.$line((string) $a['title']).']('.$abs((string) $a['url']).'): '.$line(Seo::description((string) $a['summary'], 160))."\n";
        }

        $out .= "\n## Game\n\n";
        foreach ($games as $g) {
            $desc = $line((string) $g['description']);
            $out .= '- ['.$line((string) $g['title'])."]({$host}/game/".$g['subdomain'].')'.($desc !== '' ? ': '.Seo::description($desc, 160) : '')."\n";
        }

        $stories = BedtimeStory::query()->visible()->orderByDesc('published_at')->limit(10)->get();
        if ($stories->isNotEmpty()) {
            $out .= "\n## Bed Time Stories terbaru\n\n";
            foreach ($stories as $s) {
                $out .= '- ['.$line($s->displayTitle().($s->displayTitle() !== (string) $s->title ? ' ('.$s->title.')' : '')).']('.$host.$s->url().'): '.$line((string) $s->author)."\n";
                if ($s->urlId() !== null) {
                    $out .= '  - Bahasa Indonesia: ['.$line((string) $s->title_id).']('.$host.$s->urlId().")\n";
                }
            }
        }

        return $out."\n## Tentang dan kebijakan\n\n"
            ."- [Tentang Jadidaring]({$host}/tentang)\n"
            ."- [Redaksi]({$host}/redaksi): siapa yang menerbitkan berita dan bagaimana disusun\n"
            ."- [Kebijakan Redaksi]({$host}/kebijakan-redaksi): aturan sumber dan penulisan berbantuan AI\n"
            ."- [Kebijakan Koreksi]({$host}/kebijakan-koreksi)\n"
            ."- [Kontak]({$host}/kontak)\n\n"
            ."## Optional\n\n"
            ."- [Sitemap]({$host}/sitemap.xml)\n"
            ."- [News sitemap]({$host}/news-sitemap.xml)\n"
            ."- [RSS Berita]({$host}/berita/rss.xml)\n"
            ."- [Kebijakan Privasi]({$host}/kebijakan-privasi)\n"
            ."- [Syarat & Ketentuan]({$host}/syarat-ketentuan)\n";
    }

    public function sitemap(Request $request): Response
    {
        $host = 'https://'.TenantPath::host();
        $articles = NewsCache::latest(null, 500);
        $newest = $articles === [] ? null : max(array_map(fn (array $a): string => $a['updated_at'] ?? $a['published_at'], $articles));
        $topicNewest = [];

        foreach ($articles as $a) {
            $t = $a['updated_at'] ?? $a['published_at'];
            $topicNewest[$a['topic']] = max($topicNewest[$a['topic']] ?? '', $t);
        }

        // [url, lastmod|null]. lastmod is the real last change; unknown dates are left out, never faked.
        $urls = [[$host.'/', $newest], [$host.'/berita', $newest]];

        // A topic page is listed once it has an article; an empty one (e.g. a brand-new topic) is noindex.
        foreach (array_keys(self::TOPICS) as $topic) {
            if (isset($topicNewest[$topic]) || NewsCache::total($topic) > 0) {
                $urls[] = [$host.'/berita/'.$topic, $topicNewest[$topic] ?? null];
            }
        }

        $gameProfiles = CompanyProfile::query()->live()->games()->where('subdomain', '!=', 'gamehub')->orderBy('subdomain')->get();
        $gamesNewest = $gameProfiles->max('updated_at');
        $urls[] = [$host.'/game', $gamesNewest?->toIso8601String()];

        // Thin articles (Article::isThin) are noindexed, so they never go in the sitemap.
        $thinIds = Article::thinVisibleIds();
        foreach ($articles as $article) {
            if (isset($thinIds[$article['id']])) {
                continue;
            }
            $urls[] = [$host.$article['url'], $article['updated_at'] ?? $article['published_at']];
        }

        foreach ($gameProfiles as $profile) {
            $urls[] = [$host.'/game/'.$profile->subdomain, $profile->updated_at?->toIso8601String()];
        }

        $stories = BedtimeStory::query()->visible()->orderByDesc('published_at')->get(['slug', 'slug_id', 'title_id', 'body_id', 'updated_at', 'published_at']);
        $bedtimeNewest = $stories->max('updated_at') ?? $stories->max('published_at');
        $urls[] = [$host.'/bed-time-stories', $bedtimeNewest?->toIso8601String()];
        foreach ($stories as $story) {
            $urls[] = [$host.'/bed-time-stories/'.$story->slug, ($story->updated_at ?? $story->published_at)?->toIso8601String()];
        }

        // Indonesian versions (own URLs, hreflang-paired on the pages) only where a translation exists.
        $translated = $stories->filter(fn (BedtimeStory $s): bool => $s->urlId() !== null);
        if ($translated->isNotEmpty()) {
            $urls[] = [$host.'/id/dongeng', ($translated->max('updated_at') ?? $translated->max('published_at'))?->toIso8601String()];
            foreach ($translated as $story) {
                $urls[] = [$host.$story->urlId(), ($story->updated_at ?? $story->published_at)?->toIso8601String()];
            }
        }

        // /komunitas is noindex until it has real activity (CommunityController::index), so it is not listed.

        foreach (PageController::PAGES as $path => $updated) {
            $urls[] = [$host.'/'.$path, $updated];
        }

        $urls[] = [$host.'/syarat-ketentuan', (string) config('singlepage.terms_updated_on') ?: null];

        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n"
            .'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";

        foreach ($urls as [$url, $mod]) {
            $xml .= '  <url><loc>'.e($url).'</loc>'.($mod ? '<lastmod>'.e(Carbon::parse($mod)->toW3cString()).'</lastmod>' : '').'</url>'."\n";
        }

        return response($xml.'</urlset>', 200, ['Content-Type' => 'application/xml; charset=utf-8']);
    }

    /**
     * @param  Collection<int, CompanyProfile>  $profiles
     * @return Collection<int, array{subdomain: string, title: string, description: string, image: string, avatar: string}>
     */
    private function formatGames(Collection $profiles): Collection
    {
        return $profiles->map(function (CompanyProfile $profile): array {
            $subdomain = strtolower($profile->subdomain);
            // Git games (docs/games-in-git.md) read their card text from the repo file, not the rollback html column.
            $meta = GameHubCatalog::pageMetadata(GitGames::enabled($subdomain) ? GitGames::html($subdomain) : (string) $profile->html);

            $title = $meta['title'] !== ''
                ? $meta['title']
                : ($profile->name ?: ($profile->user?->name ?: $subdomain));

            $description = $meta['description'];
            $image = $meta['image'];
            $avatar = '🎮';

            // Real gameplay screenshots captured from the live games (public/images/games/{slug}.webp).
            $preview = public_path('images/games/'.$subdomain.'.webp');
            if ($image === '' && is_file($preview)) {
                $image = '/images/games/'.$subdomain.'.webp?v='.filemtime($preview);
            }

            if ($image === '' && $title !== '') {
                $avatar = mb_strtoupper(mb_substr($title, 0, 1));
            }

            return [
                'subdomain' => $subdomain,
                'title' => $title,
                'description' => $description,
                'image' => $image,
                'avatar' => $avatar,
            ];
        });
    }
}
