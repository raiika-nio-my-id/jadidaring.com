<?php

namespace Tests\Feature;

use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** 16 Dec 2026 (Andika): the English Bed Time Stories pages are fully English, and both languages share one header layout (no shift on EN / ID). */
class BedtimeLanguageLayoutTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        $story = BedtimeStory::query()->create([
            'title' => 'The Bundle of Sticks', 'slug' => 'the-bundle-of-sticks', 'author' => 'Aesop', 'author_origin' => 'Ancient Greece',
            'author_origin_id' => 'Yunani kuno', 'adapter' => 'Dongeng Anak Kecil', 'language' => 'en',
            'body' => "An old man had sons who quarrelled.\n\nHe showed them a bundle of sticks that would not break.",
            'moral' => 'In unity there is strength.', 'status' => 'published', 'published_at' => now()->subDay(),
        ]);
        $story->update([
            'title_id' => 'Seikat Ranting',
            'body_id' => "Seorang ayah punya anak-anak yang selalu bertengkar.\n\nIa menunjukkan seikat ranting yang tidak bisa dipatahkan.",
            'moral_id' => 'Bersatu kita teguh.',
        ]);
        BedtimeCache::bump();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/bedtime-img'));
        parent::tearDown();
    }

    private function html(string $path): string
    {
        return $this->get(self::SITE.$path)->assertOk()->getContent();
    }

    /** The bt-head block with all text removed: element order, tags and classes only. */
    private function headShape(string $html): string
    {
        $this->assertSame(1, preg_match('#<div class="clay-section__header bt-head">.*?<p class="bt-head__desc">#s', $html, $m));
        $shape = preg_replace('#>[^<]*<#', '><', $m[0]);
        $shape = preg_replace('#\s(href|hreflang|lang|title|aria-current|data-current|aria-label)="[^"]*"#', '', $shape);

        return preg_replace('#\s+#', ' ', $shape);
    }

    public function test_english_listing_has_no_indonesian_ui_strings(): void
    {
        $html = $this->html('/bed-time-stories');
        $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));

        $this->assertStringContainsString('<html lang="en">', $html);
        $this->assertStringContainsString('<h1 class="clay-section__title bt-head__title">Bed Time Stories</h1>', $html);
        $this->assertStringContainsString('Classic tales and fables from their original authors, retold by Dongeng Anak Kecil.', $main);
        $this->assertStringContainsString('<h2>The Bundle of Sticks</h2>', $main);
        $this->assertStringContainsString('by <strong>Aesop</strong> <small>(Ancient Greece)</small>', $main);
        $this->assertStringContainsString('>Notify me<', $main);
        $this->assertStringContainsString('>On<', $main);

        foreach (['oleh', 'Dongeng klasik', 'diceritakan ulang', 'Seikat Ranting', 'Aktif', 'Notifikasi'] as $id) {
            $this->assertStringNotContainsString($id, $main, "English listing still shows \"{$id}\"");
        }
        // Site nav speaks English on the English page too, and marks Bed Time as current.
        $this->assertStringContainsString('<span>News</span>', $html);
        $this->assertStringNotContainsString('<span>Berita</span>', $html);
        $this->assertStringContainsString('<title>Bed Time Stories — Jadidaring</title>', $html);
    }

    public function test_indonesian_listing_stays_indonesian(): void
    {
        $html = $this->html('/id/dongeng');

        $this->assertStringContainsString('<html lang="id">', $html);
        $this->assertStringContainsString('<h2>Dongeng Seikat Ranting</h2>', $html);
        // Single-language titles (Andika, 18 Dec): the Indonesian card has no English subtitle.
        $this->assertStringNotContainsString('<p class="news-card__sub"', $html);
        $idMain = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        $this->assertStringNotContainsString('The Bundle of Sticks', html_entity_decode(strip_tags(preg_replace('#<script\b.*?<\/script>#s', '', $idMain)), ENT_QUOTES | ENT_HTML5));
        $this->assertStringContainsString('oleh <strong>Aesop</strong> <small>(Yunani kuno)</small>', $html);
        $this->assertStringContainsString('>Aktif<', $html);
        $this->assertStringContainsString('<span>Berita</span>', $html);
        $this->assertMatchesRegularExpression('#href="/bed-time-stories" class="clay-bottom-nav__item"\s+aria-current="page"#', $html);
    }

    public function test_both_listings_share_the_same_header_markup(): void
    {
        $en = $this->headShape($this->html('/bed-time-stories'));
        $id = $this->headShape($this->html('/id/dongeng'));

        $this->assertSame($en, $id);
        $this->assertStringContainsString('<div class="bt-head__row"><nav class="bt-lang"', $en);
        $this->assertStringContainsString('jd-push-bell__labels', $en);
    }

    public function test_story_pages_share_the_header_and_the_english_one_has_english_ui(): void
    {
        $en = $this->html('/bed-time-stories/the-bundle-of-sticks');
        $id = $this->html('/id/dongeng/seikat-ranting');

        $shape = fn (string $h): string => preg_replace(['#>[^<]*<#', '#\s(href|hreflang|lang|title|aria-current|data-current)="[^"]*"#', '#\s+#'], ['><', '', ' '], substr($h, strpos($h, '<div class="bt-topline">'), strpos($h, '</nav>', strpos($h, '<div class="bt-topline">')) - strpos($h, '<div class="bt-topline">')));
        $this->assertSame($shape($en), $shape($id));

        $main = substr($en, strpos($en, '<main'), strpos($en, '</main>') - strpos($en, '<main'));
        foreach (['Back to Bed Time Stories', 'Author:', 'Retold by:', 'Moral of the story', 'More stories', 'Share', 'Copy link', 'Listen to the story'] as $s) {
            $this->assertStringContainsString($s, $main);
        }
        foreach (['Kembali ke', 'Penulis:', 'Diceritakan ulang oleh:', 'Pesan moral', 'Cerita lainnya', 'Bagikan', 'Salin tautan', 'Dengarkan'] as $s) {
            $this->assertStringNotContainsString($s, $main);
        }
        // SEO stays: English <title> ends with (English), alternativeHeadline is the English title.
        $this->assertMatchesRegularExpression('#<title>[^<]*\(English\)[^<]*</title>#', $en);
        $this->assertStringContainsString('"alternativeHeadline":"The Bundle of Sticks"', $en);

        foreach (['Kembali ke Dongeng Pengantar Tidur', 'Penulis:', 'Pesan moral', 'Bagikan', 'Dengarkan cerita'] as $s) {
            $this->assertStringContainsString($s, $id);
        }
    }
}
