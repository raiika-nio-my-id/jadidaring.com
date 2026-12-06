<?php

namespace App\Support;

/**
 * Indonesian "how to play" guides for the git games (resources/game-guides/*.php),
 * shown in the guide sheet on /game/{slug}. Each guide: intro, how[], controls[], faq[{q,a}], plus optional tips[].
 */
class GameGuides
{
    private static ?array $all = null;

    public static function all(): array
    {
        if (self::$all === null) {
            $dir = resource_path('game-guides');
            $tips = require $dir.'/tips.php';
            $all = [];
            foreach (['part1', 'part2', 'part3'] as $part) {
                $all += require $dir.'/'.$part.'.php';
            }
            foreach ($all as $slug => $guide) {
                $all[$slug]['tips'] = $tips[$slug] ?? [];
            }
            self::$all = $all;
        }

        return self::$all;
    }

    public static function for(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /** All visible guide text, for word counts in tests. */
    public static function text(array $guide): string
    {
        $parts = [$guide['intro'], ...$guide['how'], ...$guide['controls'], ...($guide['tips'] ?? [])];
        foreach ($guide['faq'] as $f) {
            $parts[] = $f['q'];
            $parts[] = $f['a'];
        }

        return implode(' ', $parts);
    }
}
