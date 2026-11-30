<?php

namespace App\Support;

/**
 * Renders a news article body written in a tiny, safe markup:
 *   "## Heading" / "### Subheading" as their own block,
 *   "Poin penting" followed by "- " lines = key-points box,
 *   a block of "- " lines = bullet list, "**bold**" inline.
 * Everything is HTML-escaped first, so no raw HTML can get through.
 */
final class NewsBody
{
    public const KEYPOINTS_LABEL = 'Poin penting';

    /** @param list<string> $blocks */
    public static function render(array $blocks): string
    {
        return implode('', array_column(self::renderBlocks($blocks), 0));
    }

    /**
     * The body split for the mid-article ad: [before, after]. Only long bodies (at least $minParagraphs
     * plain paragraphs) are split, right after the $afterParagraph-th plain paragraph; otherwise
     * after is ''. A split point never lands inside a block, so the Poin penting box stays whole.
     *
     * @param  list<string>  $blocks
     * @return array{0: string, 1: string}
     */
    public static function splitForAd(array $blocks, int $minParagraphs = 8, int $afterParagraph = 5): array
    {
        $rendered = self::renderBlocks($blocks);
        $paragraphs = count(array_filter($rendered, fn (array $b): bool => $b[1]));
        if ($paragraphs < $minParagraphs) {
            return [implode('', array_column($rendered, 0)), ''];
        }

        $before = '';
        $seen = 0;
        foreach ($rendered as $i => [$html, $isParagraph]) {
            $before .= $html;
            if ($isParagraph && ++$seen === $afterParagraph) {
                return [$before, implode('', array_column(array_slice($rendered, $i + 1), 0))];
            }
        }

        return [$before, ''];
    }

    /**
     * @param  list<string>  $blocks
     * @return list<array{0: string, 1: bool}> [html, is plain paragraph]
     */
    private static function renderBlocks(array $blocks): array
    {
        $out = [];

        foreach ($blocks as $block) {
            $lines = array_values(array_filter(array_map('trim', preg_split('/\R/', $block) ?: []), fn ($l) => $l !== ''));

            if ($lines === []) {
                continue;
            }

            if (str_starts_with($block, '### ')) {
                $out[] = ['<h3 class="news-subhead news-subhead--3">'.self::inline(trim(substr($block, 4))).'</h3>', false];
            } elseif (str_starts_with($block, '## ')) {
                $out[] = ['<h2 class="news-subhead">'.self::inline(trim(substr($block, 3))).'</h2>', false];
            } elseif (self::isKeypoints($lines)) {
                $out[] = ['<aside class="news-keypoints" aria-label="'.self::KEYPOINTS_LABEL.'"><p class="news-keypoints__title">'.self::KEYPOINTS_LABEL.'</p>'.self::list(array_slice($lines, 1)).'</aside>', false];
            } elseif (self::allBullets($lines)) {
                $out[] = [self::list($lines), false];
            } else {
                $out[] = ['<p>'.nl2br(self::inline($block)).'</p>', true];
            }
        }

        return $out;
    }

    /** @param list<string> $lines */
    private static function isKeypoints(array $lines): bool
    {
        $first = strtolower(trim($lines[0], " *:#\t"));

        return count($lines) >= 2 && $first === strtolower(self::KEYPOINTS_LABEL) && self::allBullets(array_slice($lines, 1));
    }

    /** @param list<string> $lines */
    private static function allBullets(array $lines): bool
    {
        foreach ($lines as $l) {
            if (! preg_match('/^[-*] \S/', $l)) {
                return false;
            }
        }

        return $lines !== [];
    }

    /** @param list<string> $lines */
    private static function list(array $lines): string
    {
        return '<ul class="news-list">'.implode('', array_map(fn ($l) => '<li>'.self::inline(substr($l, 2)).'</li>', $lines)).'</ul>';
    }

    private static function inline(string $text): string
    {
        return preg_replace('/\*\*(?=\S)(.+?)(?<=\S)\*\*/su', '<strong>$1</strong>', e($text)) ?? e($text);
    }
}
