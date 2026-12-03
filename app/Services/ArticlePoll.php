<?php

namespace App\Services;

use App\Models\Article;
use App\Models\ArticlePollVote;
use App\Models\ArticleSocialPost;
use Illuminate\Support\Str;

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
        'kriminal' => ['Menurutmu penanganan kasus ini sudah adil?', ['Sudah adil', 'Belum adil', 'Belum tahu']],
    ];

    private const GENERIC = ['Kamu setuju dengan berita ini?', ['Setuju', 'Tidak setuju', 'Belum tahu']];

    private const PRICE = ['Kamu setuju harga segini?', ['Wajar', 'Terlalu mahal', 'Belum tahu']];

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

    /**
     * Accepts https://x.com|twitter.com|mobile.twitter.com/{handle}/status/{id} (query/fragment ignored).
     *
     * @return array{handle: string, id: string}|null
     */
    public static function parseTweetUrl(string $url): ?array
    {
        if (preg_match('#^https://(?:www\.|mobile\.)?(?:x|twitter)\.com/([A-Za-z0-9_]{1,15})/status/(\d{5,25})(?:[/?\#].*)?$#', trim($url), $m) !== 1) {
            return null;
        }

        return ['handle' => $m[1], 'id' => $m[2]];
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

    public static function initials(?string $name, string $handle): string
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

        return $letters !== '' ? $letters : mb_strtoupper(mb_substr($handle, 0, 1));
    }

    /**
     * Replace an article's X posts (max 3, order kept, duplicates dropped). Returns the invalid URLs it skipped.
     * Each item is a URL string or {url, name?, text?, posted_at?}. Name/text already stored for the same tweet
     * are kept when a later save only sends the URL (the /admin form pastes URLs only).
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
            $p = self::parseTweetUrl($url);

            if ($p === null) {
                if (trim($url) !== '') {
                    $bad[] = $url;
                }

                continue;
            }

            $name = trim(strip_tags((string) ($row['name'] ?? '')));
            $text = self::cleanExcerpt((string) ($row['text'] ?? $row['excerpt'] ?? ''));
            $at = $row['posted_at'] ?? null;

            if ($name === '' && $text === '' && $existing->has($p['id'])) {
                $old = $existing->get($p['id']);
                $name = (string) ($old->display_name ?? '');
                $text = (string) ($old->excerpt ?? '');
                $at = $old->posted_at?->toIso8601String();
            }

            try {
                $posted = $at ? \Illuminate\Support\Carbon::parse($at) : null;
            } catch (\Throwable) {
                $posted = null;
            }

            $good[$p['id']] = [
                'handle' => $p['handle'],
                'id' => $p['id'],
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
                'tweet_id' => $p['id'],
                'handle' => $p['handle'],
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
     * @return list<array{id: string, handle: string, url: string, name: string, excerpt: ?string, posted: ?string, initials: string}>
     */
    public static function socialPosts(int $articleId): array
    {
        return ArticleSocialPost::query()->where('article_id', $articleId)->orderBy('position')->get()
            ->map(function (ArticleSocialPost $p): array {
                $name = trim((string) $p->display_name) !== '' ? (string) $p->display_name : $p->handle;

                return [
                    'id' => $p->tweet_id,
                    'handle' => $p->handle,
                    'url' => $p->url(),
                    'name' => $name,
                    'excerpt' => $p->excerpt ?: null,
                    'posted' => $p->posted_at?->timezone('Asia/Makassar')->locale('id')->translatedFormat('j M Y'),
                    'initials' => self::initials($p->display_name, $p->handle),
                ];
            })->all();
    }
}
