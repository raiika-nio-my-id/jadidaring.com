<?php

namespace App\Support;

use App\Services\TenantPath;

/**
 * Search/answer-engine helpers shared by the layout and controllers: the one brand entity
 * (stable @id URIs for every JSON-LD graph), safe <title>/description lengths, and a light
 * language guess for content whose stored language tag may be wrong.
 */
final class Seo
{
    public const SITE_NAME = 'Jadidaring';

    /** @var list<string> */
    public const ALT_NAMES = ['Jaring', 'Jadi Daring'];

    public const TITLE_SUFFIX = ' — Jadidaring';

    /** Whole "Headline — Jadidaring" kept when it fits this. */
    public const TITLE_MAX = 60;

    /** Suffix-less headline kept whole up to this (fits a ~600px result line), cut at a word above it. */
    public const TITLE_HEAD_MAX = 66;

    public const DESCRIPTION_MAX = 155;

    /** Verified official profiles only (never invent one). */
    public const SAME_AS = ['https://www.instagram.com/jadidaringnews/'];

    public static function base(): string
    {
        return 'https://'.TenantPath::host();
    }

    public static function orgId(): string
    {
        return self::base().'/#organization';
    }

    public static function siteId(): string
    {
        return self::base().'/#website';
    }

    /** @return array<string, mixed> */
    public static function logo(): array
    {
        return ['@type' => 'ImageObject', '@id' => self::base().'/#logo', 'url' => self::base().'/marketing/images/logo-512.png', 'width' => 512, 'height' => 512];
    }

    /** @return array<string, mixed> */
    public static function organization(): array
    {
        return [
            '@type' => 'Organization',
            '@id' => self::orgId(),
            'name' => self::SITE_NAME,
            'alternateName' => self::ALT_NAMES,
            'url' => self::base().'/',
            'logo' => self::logo(),
            'image' => ['@id' => self::base().'/#logo'],
            'description' => 'Jadidaring (Jaring / Jadi Daring) adalah platform Indonesia untuk berita terkini, game browser gratis tanpa unduh, dongeng pengantar tidur, dan komunitas.',
            'sameAs' => self::SAME_AS,
            'publishingPrinciples' => self::base().'/kebijakan-redaksi',
            'correctionsPolicy' => self::base().'/kebijakan-koreksi',
            'contactPoint' => ['@type' => 'ContactPoint', 'contactType' => 'customer support', 'url' => self::base().'/kontak', 'availableLanguage' => ['id', 'en']],
        ];
    }

    /** @return array<string, mixed> */
    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::siteId(),
            'name' => self::SITE_NAME,
            'alternateName' => self::ALT_NAMES,
            'url' => self::base().'/',
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => self::orgId()],
            'potentialAction' => ['@type' => 'SearchAction', 'target' => ['@type' => 'EntryPoint', 'urlTemplate' => self::base().'/berita?q={search_term_string}'], 'query-input' => 'required name=search_term_string'],
        ];
    }

    /** Short reference for publisher fields (the full node is in the site-wide graph). @return array<string, mixed> */
    public static function publisher(): array
    {
        return ['@type' => 'Organization', '@id' => self::orgId(), 'name' => self::SITE_NAME, 'url' => self::base().'/', 'logo' => self::logo()];
    }

    /** The news desk byline ("Redaksi Jaring" as shown on every article), part of the brand. @return array<string, mixed> */
    public static function newsDesk(): array
    {
        return ['@type' => 'Organization', '@id' => self::base().'/redaksi#redaksi', 'name' => 'Redaksi Jaring', 'alternateName' => 'Redaksi Jadidaring',
            'url' => self::base().'/redaksi', 'parentOrganization' => ['@id' => self::orgId()]];
    }

    /**
     * <title> text for "Headline — Jadidaring" values. Search results show roughly 60 characters, so:
     * keep the suffix when the whole title fits TITLE_MAX; otherwise drop the suffix (the brand is in the
     * URL and og:site_name); a headline still longer than TITLE_HEAD_MAX is cut at a word boundary with
     * no "…" and no dangling connective word. Titles without the suffix are returned unchanged.
     */
    public static function title(?string $title): string
    {
        $title = trim((string) $title);

        if ($title === '') {
            return self::SITE_NAME;
        }

        if (! str_ends_with($title, self::TITLE_SUFFIX) || mb_strlen($title) <= self::TITLE_MAX) {
            return $title;
        }

        $head = trim(mb_substr($title, 0, mb_strlen($title) - mb_strlen(self::TITLE_SUFFIX)));

        if ($head === '') {
            return self::SITE_NAME;
        }

        if (mb_strlen($head) <= self::TITLE_HEAD_MAX) {
            return $head;
        }

        // Prefer ending at a clause break (", " / ": " / " — ") that keeps most of the room: a cut there reads
        // as a whole phrase, while a plain word cut can stop inside a name ("…dari Persib, Uston").
        $window = mb_substr($head, 0, self::TITLE_HEAD_MAX + 1);

        if (preg_match_all('/(?:[,:;]| [—–-]) /u', $window, $m, PREG_OFFSET_CAPTURE) > 0) {
            $at = mb_strlen(substr($window, 0, (int) end($m[0])[1]));

            if ($at >= (int) (self::TITLE_HEAD_MAX * 0.55)) {
                return self::cutClean(mb_substr($head, 0, $at), self::TITLE_HEAD_MAX);
            }
        }

        return self::cutClean($head, self::TITLE_HEAD_MAX);
    }

    /**
     * Meta description of at most $max chars: the whole text when it fits, else the last full sentence
     * that fits (when it keeps at least half the room), else cut at a word boundary (never mid-word)
     * without a dangling connective, plus "…".
     */
    public static function description(?string $text, int $max = self::DESCRIPTION_MAX): string
    {
        $text = trim((string) preg_replace('/\s+/u', ' ', strip_tags((string) $text)));

        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $window = mb_substr($text, 0, $max);

        if (preg_match_all('/[.!?](?=\s)/u', $window.' ', $m, PREG_OFFSET_CAPTURE) > 0) {
            $last = end($m[0]);
            $end = mb_strlen(substr($window, 0, $last[1])) + 1;

            if ($end >= (int) ($max * 0.5)) {
                return mb_substr($text, 0, $end);
            }
        }

        return self::cutClean($text, $max - 1).'…';
    }

    /** Indonesian/English connectives a cut text should not end on. */
    private const DANGLING = ['dan', 'atau', 'di', 'ke', 'dari', 'yang', 'untuk', 'dengan', 'pada', 'dalam', 'oleh', 'karena', 'tapi', 'tetapi', 'serta', 'bagi', 'soal', 'jadi', 'saat', 'usai', 'setelah', 'sebelum', 'agar', 'hingga', 'sampai', 'akan', 'ini', 'itu', 'si', 'sang', 'para', 'kata', 'vs', 'the', 'a', 'an', 'of', 'to', 'in', 'on', 'for', 'and', 'or', 'with', 'at', 'by'];

    /**
     * Cut to at most $max chars at a word boundary (a single over-long word is the only mid-word case),
     * then drop trailing punctuation and up to three dangling connective words. No ellipsis.
     */
    public static function cutClean(string $text, int $max): string
    {
        $text = trim($text);

        if (mb_strlen($text) <= $max) {
            return $text;
        }

        $slice = mb_substr($text, 0, $max + 1);
        $space = mb_strrpos($slice, ' ');
        $slice = $space !== false && $space > 0 ? mb_substr($slice, 0, $space) : mb_substr($text, 0, $max);
        $strip = fn (string $s): string => (string) preg_replace('/[\s,;:—–\-(\/&+"\'“‘]+$/u', '', $s);
        $slice = $strip($slice);

        for ($i = 0; $i < 3; $i++) {
            $space = mb_strrpos($slice, ' ');

            if ($space === false || ! in_array(mb_strtolower(mb_substr($slice, $space + 1)), self::DANGLING, true)) {
                break;
            }

            $slice = $strip(mb_substr($slice, 0, $space));
        }

        return $slice;
    }

    /**
     * BCP 47 tag for a text: "en" or "id-ID" when common function words clearly point one way,
     * otherwise the stored tag (normalised).
     */
    public static function language(string $text, ?string $stored = null): string
    {
        $words = preg_split('/[^\p{L}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $en = ['the', 'and', 'was', 'of', 'to', 'he', 'she', 'his', 'her', 'they', 'with', 'that', 'is', 'were', 'had', 'said'];
        $id = ['yang', 'dan', 'di', 'itu', 'dengan', 'tidak', 'ke', 'ini', 'ada', 'dia', 'mereka', 'akan', 'sudah', 'untuk', 'dari', 'kata'];
        $enSet = array_flip($en);
        $idSet = array_flip($id);
        $e = 0;
        $i = 0;

        foreach (array_slice($words, 0, 3000) as $w) {
            $e += isset($enSet[$w]) ? 1 : 0;
            $i += isset($idSet[$w]) ? 1 : 0;
        }

        if ($e + $i >= 8) {
            if ($e >= 2 * max(1, $i)) {
                return 'en';
            }
            if ($i >= 2 * max(1, $e)) {
                return 'id-ID';
            }
        }

        $stored = strtolower(trim((string) $stored));

        return str_starts_with($stored, 'id') ? 'id-ID' : ($stored === '' ? 'id-ID' : $stored);
    }

    /** Plain-text word count of HTML or text. */
    public static function wordCount(string $html): int
    {
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return count(preg_split('/[^\p{L}\p{N}]+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: []);
    }

    public static function json(array $data): string
    {
        return json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?: '{}';
    }
}
