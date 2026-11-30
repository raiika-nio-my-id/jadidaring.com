<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Google AdSense on/off switch. Everything is off until services.adsense.pub_id holds a real
 * publisher id (ca-pub-<digits>); there is no default or placeholder id anywhere.
 */
class AdSense
{
    public const PATTERN = '/^ca-pub-\d{10,20}$/';

    /** Paths that never load the ad script: private, account, login and editor pages. */
    private const EXCLUDED = [
        'admin', 'admin/*', 'panel', 'panel/*', 'akun', 'akun/*', 'pesan', 'pesan/*',
        'masuk', 'daftar', 'keluar', 'lupa-password', 'reset-password', 'reset-password/*', 'auth/*',
        'komunitas/halamanku', 'komunitas/halamanku/*', 'komunitas/buat', 'komunitas/buat/*',
    ];

    /** The configured publisher id, or '' when unset or malformed. */
    public static function pubId(): string
    {
        $id = trim((string) config('services.adsense.pub_id'));

        return preg_match(self::PATTERN, $id) === 1 ? $id : '';
    }

    public static function enabled(): bool
    {
        return self::pubId() !== '';
    }

    /** ads.txt line for the configured id, or null when AdSense is off. */
    public static function adsTxt(): ?string
    {
        $id = self::pubId();

        return $id === '' ? null : 'google.com, '.substr($id, 3).", DIRECT, f08c47fec0942fa0\n";
    }

    /** Whether this page may carry the AdSense account meta + script. */
    public static function allowedOn(Request $request, bool $noindex = false): bool
    {
        if (! self::enabled() || $noindex) {
            return false;
        }

        $host = strtolower($request->getHost());
        if (str_starts_with($host, 'admin.') || str_starts_with($host, 'panel.')) {
            return false;
        }

        return ! $request->is(...self::EXCLUDED);
    }
}
