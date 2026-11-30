<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Google AdSense. Two switches:
 * - services.adsense.pub_id (server .env, ca-pub-<digits>): turns on ads.txt and the
 *   google-adsense-account meta tag, which AdSense needs for site verification and review.
 * - the admin setting adsense_enabled (/admin/iklan, default off): loads adsbygoogle.js, i.e.
 *   actually shows ads to readers. Off means verification stays live but no ads appear.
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

    public const SETTING = 'adsense_enabled';

    private const CACHE_KEY = 'setting:adsense_enabled';

    /** A publisher id is configured (ads.txt + verification meta are live). */
    public static function enabled(): bool
    {
        return self::pubId() !== '';
    }

    /** The admin toggle "Tampilkan iklan" (default off). */
    public static function adsOn(): bool
    {
        try {
            return Cache::rememberForever(self::CACHE_KEY, fn (): string => Setting::getValue(self::SETTING, '0') ?? '0') === '1';
        } catch (Throwable) {
            return false;
        }
    }

    public static function setAdsOn(bool $on): void
    {
        Setting::query()->updateOrCreate(['key' => self::SETTING], ['value' => $on ? '1' : '0']);
        Cache::forget(self::CACHE_KEY);
    }

    /** Ads are actually served to readers: id configured and admin toggle on. */
    public static function showsAds(): bool
    {
        return self::enabled() && self::adsOn();
    }

    /** ads.txt line for the configured id, or null when AdSense is off. */
    public static function adsTxt(): ?string
    {
        $id = self::pubId();

        return $id === '' ? null : 'google.com, '.substr($id, 3).", DIRECT, f08c47fec0942fa0\n";
    }

    /** Whether this page may carry the AdSense account meta (and, when showsAds(), the script). */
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
