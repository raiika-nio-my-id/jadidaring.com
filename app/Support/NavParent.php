<?php

namespace App\Support;

use App\Http\Controllers\ClayController;
use Illuminate\Http\Request;

/**
 * The "up one level" target for the header back button. Pure path logic: a level-1 page
 * (home, a single-segment page such as /berita or /akun, /id/dongeng, the member's own
 * profile) has no parent, so the button is hidden there. Deeper pages map to the page one
 * level up in the site hierarchy; anything not listed trims the last URL segment.
 */
final class NavParent
{
    /** @return array{url: string, label: string}|null */
    public static function forRequest(Request $request, bool $en): ?array
    {
        $user = $request->user();
        $self = $user && $user->username ? 'u/'.$user->username : null;

        return self::resolve($request->path(), $en, $self);
    }

    /** @return array{url: string, label: string}|null */
    public static function resolve(string $path, bool $en = false, ?string $selfPath = null): ?array
    {
        $segs = array_values(array_filter(explode('/', trim($path, '/')), fn (string $s): bool => $s !== ''));
        $n = count($segs);
        if ($n <= 1 || $segs === ['id', 'dongeng'] || ($selfPath !== null && implode('/', $segs) === $selfPath)) {
            return null;
        }

        $parent = match ($segs[0]) {
            'berita' => $n === 2 ? ['berita'] : ($n === 3 ? ['berita', $segs[1]] : array_slice($segs, 0, 3)),
            'bed-time-stories' => ['bed-time-stories'],
            'id' => $segs[1] === 'dongeng' ? ['id', 'dongeng'] : array_slice($segs, 0, $n - 1),
            'game' => ($n === 3 && $segs[2] === 'syarat-ketentuan') ? ['game', $segs[1], 'play'] : ['game'],
            'u' => $n === 2 ? ['komunitas'] : ['u', $segs[1]],
            'akun' => ['akun'],
            'reset-password', 'auth' => ['masuk'],
            default => array_slice($segs, 0, $n - 1),
        };

        $url = '/'.implode('/', $parent);

        return ['url' => $url, 'label' => self::label($parent, $en)];
    }

    /** @param list<string> $parent */
    private static function label(array $parent, bool $en): string
    {
        $url = implode('/', $parent);
        $fixed = [
            'berita' => $en ? 'News' : 'Berita',
            'game' => 'Game',
            'komunitas' => $en ? 'Community' : 'Komunitas',
            'bed-time-stories' => 'Bed Time Stories',
            'id/dongeng' => 'Dongeng',
            'akun' => $en ? 'Account' : 'Akun',
            'masuk' => $en ? 'Sign in' : 'Masuk',
        ];
        if (isset($fixed[$url])) {
            return $fixed[$url];
        }
        if (count($parent) === 2 && $parent[0] === 'berita') {
            return ClayController::TOPICS[$parent[1]] ?? ($en ? 'News' : 'Berita');
        }
        if ($parent[0] === 'u' && isset($parent[1]) && count($parent) === 2) {
            return '@'.$parent[1];
        }
        if ($parent[0] === 'game') {
            return 'Game';
        }

        return ucfirst(str_replace('-', ' ', (string) end($parent)));
    }
}
