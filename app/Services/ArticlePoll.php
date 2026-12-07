<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticlePollVote;
use App\Models\ArticleSocialPost;
use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Throwable;

/**
 * Discussion question + 2-4 answer options per article. An article's own poll_question/poll_options win;
 * otherwise a cheap template by topic (with a few title keywords). Computed at read time, never an LLM call.
 * Votes store the option INDEX, so editing options keeps the votes attached to the same positions.
 */
final class ArticlePoll
{
    private const TOPIC = [
        'politik' => ['Menurutmu, langkah ini sudah tepat?', ['Tepat', 'Kurang tepat', 'Belum bisa menilai']],
        'gaming' => ['Kamu tertarik mencoba ini?', ['Tertarik', 'Biasa saja', 'Tidak']],
        'saham' => ['Menurutmu arah pasar berikutnya?', ['Naik', 'Turun', 'Datar']],
        'ekonomi' => ['Apakah dampaknya terasa ke kantongmu?', ['Terasa banget', 'Sedikit', 'Belum terasa']],
        'indonesia' => ['Bagaimana pendapatmu soal ini?', ['Setuju', 'Tidak setuju', 'Netral']],
        'musibah' => ['Apa yang kamu rasakan membaca ini?', ['Prihatin', 'Cemas', 'Ingin membantu']],
        'teknologi' => ['Kamu tertarik memakai teknologi ini?', ['Tertarik', 'Biasa saja', 'Tidak']],
        'sosmed' => ['Menurutmu tren ini seru atau berlebihan?', ['Seru', 'Berlebihan', 'Biasa saja']],
        'olahraga' => ['Menurutmu hasil ini sesuai harapan?', ['Sesuai', 'Mengecewakan', 'Belum bisa menilai']],
        'kriminal' => ['Menurutmu penanganan kasus ini sudah adil?', ['Sudah adil', 'Belum adil', 'Belum tahu']],
    ];

    private const GENERIC = ['Kamu setuju dengan berita ini?', ['Setuju', 'Tidak setuju', 'Belum tahu']];

    private const PRICE = ['Kamu setuju harga segini?', ['Wajar', 'Terlalu mahal', 'Belum tahu']];


    public const SETTING = 'poll_enabled';

    private const SETTING_CACHE = 'setting:poll_enabled';

    /** Admin toggle "Tampilkan polling pembaca" (default off). Vote data and editor fields stay either way. */
    public static function enabled(): bool
    {
        try {
            return Cache::rememberForever(self::SETTING_CACHE, fn (): string => Setting::getValue(self::SETTING, '0') ?? '0') === '1';
        } catch (Throwable) {
            return false;
        }
    }

    public static function setEnabled(bool $on): void
    {
        Setting::query()->updateOrCreate(['key' => self::SETTING], ['value' => $on ? '1' : '0']);
        Cache::forget(self::SETTING_CACHE);
        NewsCache::bump();
    }

    /**
     * @param  mixed  $options  poll_options column
     * @return array{q: string, options: list<string>, custom: bool}
     */
    public static function resolve(string $topic, string $title, ?string $question, mixed $options): array
    {
        $opts = self::cleanOptions($options);
        $question = trim((string) $question);

        if ($question !== '' && count($opts) >= 2) {
            return ['q' => $question, 'options' => $opts, 'custom' => true];
        }

        if (! in_array($topic, ['musibah', 'kriminal'], true) && preg_match('/\b(harga|tarif|bbm|ump|pajak)\b/iu', $title) === 1) {
            [$q, $o] = self::PRICE;
        } else {
            [$q, $o] = self::TOPIC[$topic] ?? self::GENERIC;
        }

        return ['q' => $q, 'options' => $o, 'custom' => false];
    }

    /** @return list<string> */
    public static function cleanOptions(mixed $options): array
    {
        $out = [];

        foreach (is_array($options) ? $options : [] as $o) {
            $o = trim(strip_tags((string) $o));

            if ($o !== '') {
                $out[] = Str::limit($o, 40, '');
            }
        }

        return array_slice(array_values($out), 0, 4);
    }

    /** @return array{counts: list<int>, total: int} */
    public static function counts(int $articleId, int $optionCount): array
    {
        $rows = ArticlePollVote::query()->where('article_id', $articleId)->select('option')->selectRaw('count(*) as n')->groupBy('option')->pluck('n', 'option');
        $counts = [];

        for ($i = 0; $i < $optionCount; $i++) {
            $counts[] = (int) ($rows[$i] ?? 0);
        }

        return ['counts' => $counts, 'total' => array_sum($counts)];
    }

    public static function voterHash(string $deviceId): string
    {
        return hash_hmac('sha256', 'poll-voter:'.$deviceId, (string) config('app.key'));
    }

    public static function ipHash(string $ip): string
    {
        return hash_hmac('sha256', 'poll-ip:'.$ip, (string) config('app.key'));
    }

    /** @var array<string, string> */
    public const PLATFORMS = [
        'x' => 'X',
        'youtube' => 'YouTube',
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'facebook' => 'Facebook',
        'threads' => 'Threads',
        'reddit' => 'Reddit',
    ];

    public static function platformLabel(string $platform): string
    {
        return self::PLATFORMS[$platform] ?? Str::title($platform);
    }

    /**
     * Accepts a public post/comment URL from a known platform. Query/fragment ignored except where required (YouTube lc).
     *
     * @return array{platform: string, handle: string, id: string, url: string}|null
     */
    public static function parseSocialUrl(string $url): ?array
    {
        $url = trim($url);
        if ($url === '' || preg_match('#^https://#i', $url) !== 1) {
            return null;
        }

        if (preg_match('#^https://(?:www\.|mobile\.)?(?:x|twitter)\.com/([A-Za-z0-9_]{1,15})/status/(\d{5,25})(?:[/?\#].*)?$#i', $url, $m) === 1) {
            return ['platform' => 'x', 'handle' => $m[1], 'id' => $m[2], 'url' => 'https://x.com/'.$m[1].'/status/'.$m[2]];
        }

        if (preg_match('~^https://(?:www\.)?youtube\.com/watch\?([^#]+)~i', $url, $m) === 1) {
            parse_str($m[1], $q);
            $v = (string) ($q['v'] ?? '');
            if (preg_match('/^[A-Za-z0-9_-]{6,}$/', $v) === 1) {
                $canonical = 'https://www.youtube.com/watch?v='.$v;
                $id = $v;
                if (isset($q['lc']) && is_string($q['lc']) && $q['lc'] !== '') {
                    $canonical .= '&lc='.rawurlencode($q['lc']);
                    $id = $q['lc'];
                }

                return ['platform' => 'youtube', 'handle' => '', 'id' => Str::limit($id, 64, ''), 'url' => $canonical];
            }
        }

        if (preg_match('#^https://youtu\.be/([A-Za-z0-9_-]{6,})#i', $url, $m) === 1) {
            return ['platform' => 'youtube', 'handle' => '', 'id' => $m[1], 'url' => 'https://www.youtube.com/watch?v='.$m[1]];
        }

        if (preg_match('#^https://(?:www\.)?instagram\.com/(?:p|reel|reels|tv)/([A-Za-z0-9_-]+)#i', $url, $m) === 1) {
            return ['platform' => 'instagram', 'handle' => '', 'id' => $m[1], 'url' => 'https://www.instagram.com/p/'.$m[1].'/'];
        }

        if (preg_match('#^https://(?:www\.)?tiktok\.com/@([A-Za-z0-9._]+)/video/(\d+)#i', $url, $m) === 1) {
            return ['platform' => 'tiktok', 'handle' => $m[1], 'id' => $m[2], 'url' => 'https://www.tiktok.com/@'.$m[1].'/video/'.$m[2]];
        }

        if (preg_match('#^https://(?:www\.)?(?:facebook\.com|fb\.com|fb\.watch)/.+#i', $url) === 1) {
            return self::genericSocial('facebook', $url);
        }

        if (preg_match('#^https://(?:www\.)?threads\.(?:net|com)/.+#i', $url) === 1) {
            return self::genericSocial('threads', $url);
        }

        if (preg_match('#^https://(?:www\.)?reddit\.com/.+#i', $url) === 1) {
            return self::genericSocial('reddit', $url);
        }

        return null;
    }

    /** @return array{platform: string, handle: string, id: string, url: string} */
    private static function genericSocial(string $platform, string $url): array
    {
        $clean = preg_replace('/[?#].*$/', '', $url) ?? $url;

        return ['platform' => $platform, 'handle' => '', 'id' => substr(hash('sha256', $clean), 0, 24), 'url' => $clean];
    }

    /**
     * @return array{handle: string, id: string}|null
     */
    public static function parseTweetUrl(string $url): ?array
    {
        $p = self::parseSocialUrl($url);

        return $p && $p['platform'] === 'x' ? ['handle' => $p['handle'], 'id' => $p['id']] : null;
    }

    public static function cleanExcerpt(string $text): string
    {
        $t = trim(html_entity_decode(strip_tags($text), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $t = preg_replace('#https://t\.co/\S+#i', '', $t) ?? $t;
        $t = preg_replace('/^(?:@[A-Za-z0-9_]+\s+)+/', '', $t) ?? $t; // reply mentions, not part of the comment
        $t = trim(preg_replace("/[ \t]+/u", ' ', $t) ?? $t);
        $t = trim(preg_replace("/\n{3,}/", "\n\n", $t) ?? $t);

        return $t === '' ? '' : Str::limit($t, 400, '…');
    }

    public static function initials(?string $name, ?string $handle = ''): string
    {
        $name = trim((string) $name);
        $letters = '';

        if ($name !== '') {
            foreach (preg_split('/\s+/', $name) ?: [] as $part) {
                if ($part !== '') {
                    $letters .= mb_strtoupper(mb_substr($part, 0, 1));
                }

                if (mb_strlen($letters) >= 2) {
                    break;
                }
            }
        }

        $handle = trim((string) $handle);

        return $letters !== '' ? $letters : ($handle !== '' ? mb_strtoupper(mb_substr($handle, 0, 1)) : '?');
    }

    /**
     * Replace an article's sourced comments (max 3, order kept, duplicates dropped). Returns the invalid URLs it skipped.
     * Each item is a URL string or {url, platform?, name?, text?, posted_at?}. Name/text already stored for the same
     * item are kept when a later save only sends the URL (the /admin form pastes URLs only).
     *
     * @param  list<string|array<string, mixed>>  $items
     * @return list<string>
     */
    public static function syncSocialPosts(Article $article, array $items): array
    {
        $existing = ArticleSocialPost::query()->where('article_id', $article->id)->get()->keyBy('tweet_id');
        $good = [];
        $bad = [];

        foreach ($items as $item) {
            $row = is_array($item) ? $item : ['url' => $item];
            $url = (string) ($row['url'] ?? $row['href'] ?? '');
            $p = self::parseSocialUrl($url);

            if ($p === null) {
                if (trim($url) !== '') {
                    $bad[] = $url;
                }

                continue;
            }

            $platform = strtolower(trim((string) ($row['platform'] ?? '')));
            if ($platform !== '' && isset(self::PLATFORMS[$platform])) {
                $p['platform'] = $platform;
            }

            $name = trim(strip_tags((string) ($row['name'] ?? '')));
            $text = self::cleanExcerpt((string) ($row['text'] ?? $row['excerpt'] ?? ''));
            $at = $row['posted_at'] ?? null;

            if ($name === '' && $text === '' && $existing->has($p['id'])) {
                $old = $existing->get($p['id']);
                $name = (string) ($old->display_name ?? '');
                $text = (string) ($old->excerpt ?? '');
                $at = $old->posted_at?->toIso8601String();
                if (empty($p['handle']) && is_string($old->handle)) {
                    $p['handle'] = $old->handle;
                }
            }

            try {
                $posted = $at ? \Illuminate\Support\Carbon::parse($at) : null;
            } catch (\Throwable) {
                $posted = null;
            }

            $extId = $p['id'];
            if (strlen($extId) > 25) {
                $extId = substr(hash('sha256', $p['platform'].':'.$extId), 0, 24);
            }

            $good[$p['platform'].':'.$extId] = [
                'platform' => $p['platform'],
                'handle' => $p['handle'],
                'id' => $extId,
                'url' => $p['url'],
                'name' => $name === '' ? null : Str::limit($name, 80, ''),
                'excerpt' => $text === '' ? null : $text,
                'posted_at' => $posted,
            ];
        }

        $good = array_slice(array_values($good), 0, 3);
        ArticleSocialPost::query()->where('article_id', $article->id)->delete();

        foreach ($good as $i => $p) {
            ArticleSocialPost::query()->create([
                'article_id' => $article->id,
                'platform' => $p['platform'],
                'tweet_id' => $p['id'],
                'handle' => $p['handle'],
                'source_url' => $p['url'],
                'display_name' => $p['name'],
                'excerpt' => $p['excerpt'],
                'posted_at' => $p['posted_at'],
                'position' => $i,
            ]);
        }

        NewsCache::bump();

        return $bad;
    }

    /**
     * @return list<array{id: string, platform: string, platform_label: string, handle: string, url: string, name: string, excerpt: ?string, posted: ?string, at: ?string, initials: string}>
     */
    public static function socialPosts(int $articleId): array
    {
        return ArticleSocialPost::query()->where('article_id', $articleId)->orderBy('position')->get()
            ->map(function (ArticleSocialPost $p): array {
                $platform = isset(self::PLATFORMS[$p->platform]) ? (string) $p->platform : 'x';
                $handle = (string) $p->handle;
                $name = trim((string) $p->display_name);
                if ($name === '') {
                    $name = $handle !== '' ? $handle : self::platformLabel($platform);
                }

                return [
                    'id' => $p->tweet_id,
                    'platform' => $platform,
                    'platform_label' => self::platformLabel($platform),
                    'handle' => $handle,
                    'url' => $p->url(),
                    'name' => $name,
                    'excerpt' => $p->excerpt ?: null,
                    'posted' => $p->posted_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y'),
                    'at' => $p->posted_at?->toIso8601String(),
                    'initials' => self::initials($p->display_name, $handle),
                ];
            })->all();
    }
}
