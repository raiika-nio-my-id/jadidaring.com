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

    /**
     * Replace an article's X posts (max 3, order kept, duplicates dropped). Returns the invalid URLs it skipped.
     *
     * @param  list<string>  $urls
     * @return list<string>
     */
    public static function syncSocialPosts(Article $article, array $urls): array
    {
        $good = [];
        $bad = [];

        foreach ($urls as $u) {
            $p = self::parseTweetUrl((string) $u);

            if ($p === null) {
                if (trim((string) $u) !== '') {
                    $bad[] = (string) $u;
                }

                continue;
            }

            $good[$p['id']] = $p;
        }

        $good = array_slice(array_values($good), 0, 3);
        ArticleSocialPost::query()->where('article_id', $article->id)->delete();

        foreach ($good as $i => $p) {
            ArticleSocialPost::query()->create(['article_id' => $article->id, 'tweet_id' => $p['id'], 'handle' => $p['handle'], 'position' => $i]);
        }

        NewsCache::bump();

        return $bad;
    }

    /** @return list<array{id: string, handle: string, url: string}> */
    public static function socialPosts(int $articleId): array
    {
        return ArticleSocialPost::query()->where('article_id', $articleId)->orderBy('position')->get()
            ->map(fn (ArticleSocialPost $p): array => ['id' => $p->tweet_id, 'handle' => $p->handle, 'url' => $p->url()])->all();
    }
}
