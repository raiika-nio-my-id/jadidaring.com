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

    /**
     * Manual ad positions (Auto ads stays off in AdSense). Each has its own ad unit id
     * (/admin/iklan, empty by default); a slot renders only when showsAds() and its id is set.
     * Value = where it appears, shown to the admin.
     */
    public const SLOTS = [
        'article_after_body' => 'Detail berita: setelah isi artikel dan tombol Bagikan, sebelum Sumber & Komentar.',
        'article_mid' => 'Detail berita panjang (minimal 8 paragraf): di antara paragraf ke-5 dan ke-6. Tidak pernah di layar pertama atau di dalam Poin penting.',
        'news_list_infeed' => 'Daftar berita & halaman topik: di sela kartu, setelah kartu ke-6 dan ke-12 (maks. 2 per halaman).',
        'bedtime_after_story' => 'Detail Bed Time Stories: setelah pesan moral dan tombol Bagikan.',
        'game_catalog_infeed' => 'Katalog /game: setelah 6 kartu game pertama (tidak pernah di halaman main game).',
    ];

    public const SLOT_PATTERN = '/^\d{8,20}$/';

    private const SLOTS_CACHE_KEY = 'setting:adsense_slots';

    /** Paths that never get an ad slot, on top of EXCLUDED: game play pages and embeds. */
    private const SLOT_EXCLUDED = ['game/*', '*/embed', '*/embed/*', 'embed/*'];

    public static function slotSettingKey(string $slot): string
    {
        return 'adsense_slot_'.$slot;
    }

    /** @return array<string, string> slot name => ad unit id ('' when unset) */
    public static function slotIds(): array
    {
        try {
            $stored = Cache::rememberForever(self::SLOTS_CACHE_KEY, function (): array {
                $keys = array_map(self::slotSettingKey(...), array_keys(self::SLOTS));

                return Setting::query()->whereIn('key', $keys)->pluck('value', 'key')->map(fn ($v): string => (string) $v)->all();
            });
        } catch (Throwable) {
            $stored = [];
        }

        $ids = [];
        foreach (array_keys(self::SLOTS) as $slot) {
            $id = trim((string) ($stored[self::slotSettingKey($slot)] ?? ''));
            $ids[$slot] = preg_match(self::SLOT_PATTERN, $id) === 1 ? $id : '';
        }

        return $ids;
    }

    /** @param array<string, string> $ids slot name => ad unit id ('' clears it) */
    public static function setSlotIds(array $ids): void
    {
        foreach ($ids as $slot => $id) {
            if (! array_key_exists($slot, self::SLOTS)) {
                continue;
            }
            Setting::query()->updateOrCreate(['key' => self::slotSettingKey($slot)], ['value' => (string) $id]);
        }
        Cache::forget(self::SLOTS_CACHE_KEY);
    }

    /** The ad unit id to render for $slot on this page, or '' (render nothing). */
    public static function slotFor(string $slot, Request $request, bool $noindex = false): string
    {
        if (! self::showsAds() || ! self::allowedOn($request, $noindex) || $request->is(...self::SLOT_EXCLUDED)) {
            return '';
        }

        return self::slotIds()[$slot] ?? '';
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
