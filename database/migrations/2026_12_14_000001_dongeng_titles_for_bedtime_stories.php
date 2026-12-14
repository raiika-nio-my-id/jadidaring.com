<?php

use App\Services\BedtimeCache;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Every Bed Time Story gets an Indonesian "Dongeng …" title (title_id), shown as the H1/card title on both the
 * English and the Indonesian page with the English title as subtitle. Existing Indonesian titles get the
 * "Dongeng" lead word; stories with no Indonesian title get one from the list of classic titles below.
 * URLs (slug, slug_id) are not touched.
 */
return new class extends Migration
{
    /** @var array<string, string> English slug => Indonesian title, for stories that have none yet. */
    private const FALLBACK = [
        'the-lion-and-the-mouse' => 'Singa dan Tikus',
        'the-ugly-duckling' => 'Itik Buruk Rupa',
        'the-tortoise-and-the-hare' => 'Kura-kura dan Kelinci',
        'the-crow-and-the-pitcher' => 'Gagak dan Kendi',
        'the-ant-and-the-grasshopper' => 'Semut dan Belalang',
        'the-boy-who-cried-wolf' => 'Anak Gembala dan Serigala',
        'the-fox-and-the-grapes' => 'Rubah dan Anggur',
        'the-princess-and-the-pea' => 'Putri dan Kacang Polong',
        'the-north-wind-and-the-sun' => 'Angin Utara dan Matahari',
        'the-tale-of-peter-rabbit' => 'Peter Rabbit',
        'the-town-mouse-and-the-country-mouse' => 'Tikus Kota dan Tikus Desa',
        'the-dog-and-his-reflection' => 'Anjing dan Bayangannya',
        'the-elves-and-the-shoemaker' => 'Peri-peri Kecil dan Tukang Sepatu',
        'the-milkmaid-and-her-pail' => 'Gadis Pemerah Susu dan Embernya',
        'the-fox-and-the-stork' => 'Rubah dan Bangau',
        'thumbelina' => 'Thumbelina',
        'the-emperors-new-clothes' => 'Baju Baru Sang Kaisar',
        'the-golden-goose' => 'Angsa Emas',
        'how-the-camel-got-his-hump' => 'Bagaimana Unta Mendapat Punuknya',
        'the-town-musicians-of-bremen' => 'Musisi Kota Bremen',
        'belling-the-cat' => 'Mengalungkan Lonceng pada Kucing',
        'the-nightingale' => 'Burung Bulbul',
        'the-elephants-child' => 'Anak Gajah',
        'the-frog-prince' => 'Pangeran Katak',
        'the-hare-and-the-hedgehog' => 'Kelinci dan Landak',
        'the-tale-of-mrs-tiggy-winkle' => 'Nyonya Tiggy-Winkle',
    ];

    public function up(): void
    {
        $now = now();

        foreach (DB::table('bedtime_stories')->get(['id', 'slug', 'title_id']) as $row) {
            $current = trim((string) $row->title_id);
            $base = $current !== '' ? $current : (self::FALLBACK[$row->slug] ?? '');

            if ($base === '') {
                continue;
            }

            $title = self::dongeng($base);

            if ($title === $current) {
                continue;
            }

            DB::table('bedtime_stories')->where('id', $row->id)->update(['title_id' => $title, 'updated_at' => $now]);
        }

        BedtimeCache::bump();
    }

    public function down(): void
    {
        // Titles keep the "Dongeng" lead word; nothing to undo.
    }

    private static function dongeng(string $title): string
    {
        if (preg_match('/^(Dongeng|Fabel)\b/iu', $title) === 1) {
            return $title;
        }

        $bare = trim((string) preg_replace('/^(Kisah|Cerita)\s+/iu', '', $title));

        return mb_substr('Dongeng '.($bare !== '' ? $bare : $title), 0, 160);
    }
};
