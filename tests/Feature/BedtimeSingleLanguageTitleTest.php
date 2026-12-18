<?php

namespace Tests\Feature;

use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** 18 Dec 2026 (Andika): "titlenya berupa 1 bahasa saja, sesuai bahasa yg d pilih". Story titles show only the page language. */
class BedtimeSingleLanguageTitleTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const BASE = 'https://jadidaring.test';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        foreach ([
            ['The Bundle of Sticks', 'the-bundle-of-sticks', 'Seikat Ranting', 'seikat-ranting', 3],
            ['The Cat That Walked by Himself', 'the-cat-that-walked-by-himself', 'Kucing yang Berjalan Sendiri', 'kucing-yang-berjalan-sendiri', 2],
            ['The Crow and the Fox', 'the-crow-and-the-fox', 'Gagak dan Rubah', 'gagak-dan-rubah', 1],
        ] as [$en, $slug, $id, $slugId, $days]) {
            $story = BedtimeStory::query()->create([
                'title' => $en, 'slug' => $slug, 'author' => 'Aesop', 'adapter' => 'Dongeng Anak Kecil', 'language' => 'en',
                'body' => "Once upon a time.\n\nAnd they lived happily.", 'status' => 'published', 'published_at' => now()->subDays($days),
            ]);
            $story->update(['title_id' => $id, 'slug_id' => $slugId, 'body_id' => "Pada zaman dahulu.\n\nDan mereka hidup bahagia."]);
        }
        BedtimeCache::bump();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/bedtime-img'));
        parent::tearDown();
    }

    /** Visible text of <main> (tags, attributes such as alt / hreflang / JSON-LD removed). */
    private function mainText(string $path): string
    {
        $html = $this->get(self::SITE.$path)->assertOk()->getContent();
        $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        $main = preg_replace('#<script\b.*?</script>#s', '', $main);

        return html_entity_decode(strip_tags($main), ENT_QUOTES | ENT_HTML5);
    }

    private function mainHtml(string $path): string
    {
        $html = $this->get(self::SITE.$path)->assertOk()->getContent();

        return substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
    }

    public function test_english_pages_show_only_english_titles(): void
    {
        foreach (['/bed-time-stories', '/bed-time-stories/the-cat-that-walked-by-himself'] as $path) {
            $text = $this->mainText($path);
            $this->assertStringContainsString('The Cat That Walked by Himself', $text, $path);
            foreach (['Kucing yang Berjalan Sendiri', 'Seikat Ranting', 'Gagak dan Rubah'] as $idTitle) {
                $this->assertStringNotContainsString($idTitle, $text, "{$path} shows Indonesian title {$idTitle}");
            }
            $this->assertStringNotContainsString('bedtime-subtitle', $this->mainHtml($path));
            $this->assertStringNotContainsString('news-card__sub', $this->mainHtml($path));
        }

        $story = $this->mainHtml('/bed-time-stories/the-cat-that-walked-by-himself');
        $this->assertMatchesRegularExpression('#<h1 class="clay-section__title"\s+lang="en"\s+data-tts-item>The Cat That Walked by Himself</h1>#', $story);
        // Neighbours and "More stories" cards use English titles.
        $this->assertStringContainsString('The Bundle of Sticks', $this->mainText('/bed-time-stories/the-cat-that-walked-by-himself'));
        $this->assertStringContainsString('The Crow and the Fox', $this->mainText('/bed-time-stories/the-cat-that-walked-by-himself'));
    }

    public function test_indonesian_pages_show_only_indonesian_titles(): void
    {
        foreach (['/id/dongeng', '/id/dongeng/kucing-yang-berjalan-sendiri'] as $path) {
            $text = $this->mainText($path);
            $this->assertStringContainsString('Dongeng Kucing yang Berjalan Sendiri', $text, $path);
            foreach (['The Cat That Walked by Himself', 'The Bundle of Sticks', 'The Crow and the Fox'] as $enTitle) {
                $this->assertStringNotContainsString($enTitle, $text, "{$path} shows English title {$enTitle}");
            }
            $this->assertStringNotContainsString('bedtime-subtitle', $this->mainHtml($path));
            $this->assertStringNotContainsString('news-card__sub', $this->mainHtml($path));
        }

        $story = $this->mainHtml('/id/dongeng/kucing-yang-berjalan-sendiri');
        $this->assertMatchesRegularExpression('#<h1 class="clay-section__title"\s+lang="id"\s+data-tts-item>Dongeng Kucing yang Berjalan Sendiri</h1>#', $story);
        $this->assertStringContainsString('Dongeng Seikat Ranting', $this->mainText('/id/dongeng/kucing-yang-berjalan-sendiri'));
    }

    public function test_page_titles_are_in_the_page_language_and_seo_links_stay(): void
    {
        $en = $this->get(self::SITE.'/bed-time-stories/the-cat-that-walked-by-himself')->assertOk()->getContent();
        $id = $this->get(self::SITE.'/id/dongeng/kucing-yang-berjalan-sendiri')->assertOk()->getContent();

        $this->assertStringContainsString('<title>The Cat That Walked by Himself (English) — Jadidaring</title>', $en);
        $this->assertStringContainsString('<title>Dongeng Kucing yang Berjalan Sendiri — Jadidaring</title>', $id);

        foreach ([$en, $id] as $html) {
            $this->assertStringContainsString('<link rel="alternate" hreflang="en" href="'.self::BASE.'/bed-time-stories/the-cat-that-walked-by-himself">', $html);
            $this->assertStringContainsString('<link rel="alternate" hreflang="id" href="'.self::BASE.'/id/dongeng/kucing-yang-berjalan-sendiri">', $html);
            $this->assertStringContainsString('<link rel="alternate" hreflang="x-default" href="'.self::BASE.'/bed-time-stories/the-cat-that-walked-by-himself">', $html);
            $this->assertStringContainsString('"alternativeHeadline":"The Cat That Walked by Himself"', $html);
        }
        $this->assertStringContainsString('<link rel="canonical" href="'.self::BASE.'/bed-time-stories/the-cat-that-walked-by-himself">', $en);
        $this->assertStringContainsString('<link rel="canonical" href="'.self::BASE.'/id/dongeng/kucing-yang-berjalan-sendiri">', $id);
    }

    public function test_indonesian_page_without_an_indonesian_title_is_not_possible_but_english_page_without_title_id_shows_english(): void
    {
        BedtimeStory::query()->where('slug', 'the-crow-and-the-fox')->firstOrFail()->update(['title_id' => null, 'slug_id' => null, 'body_id' => null]);
        BedtimeCache::bump();

        $html = $this->mainHtml('/bed-time-stories/the-crow-and-the-fox');
        $this->assertMatchesRegularExpression('#<h1 class="clay-section__title"\s+lang="en"\s+data-tts-item>The Crow and the Fox</h1>#', $html);
    }
}
