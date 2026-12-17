<?php

namespace Tests\Feature;

use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** The header up-link goes one level up the site hierarchy (never history.back) and is absent on level-1 pages. */
class NavUpLinkTest extends TestCase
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
            'body' => 'An old man had sons who quarrelled.', 'moral' => 'In unity there is strength.',
            'status' => 'published', 'published_at' => now()->subDay(),
        ]);
        $story->update(['title_id' => 'Seikat Ranting', 'body_id' => 'Seorang ayah punya anak.', 'moral_id' => 'Bersatu kita teguh.']);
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

    public function test_level_one_pages_have_no_up_link_but_keep_the_bottom_nav(): void
    {
        foreach (['/', '/berita', '/game', '/komunitas', '/bed-time-stories', '/id/dongeng', '/masuk'] as $path) {
            $html = $this->html($path);
            $this->assertStringNotContainsString('data-nav-up', $html, $path);
            $this->assertSame(5, substr_count($html, 'class="clay-bottom-nav__item"'), $path);
        }
    }

    public function test_english_story_links_up_to_the_english_listing(): void
    {
        $html = $this->html('/bed-time-stories/the-bundle-of-sticks');
        $this->assertMatchesRegularExpression('#<a href="/bed-time-stories" class="clay-header__back" data-nav-up aria-label="Back to Bed Time Stories"#', $html);
    }

    public function test_indonesian_story_links_up_to_the_dongeng_listing(): void
    {
        $html = $this->html('/id/dongeng/seikat-ranting');
        $this->assertMatchesRegularExpression('#<a href="/id/dongeng" class="clay-header__back" data-nav-up aria-label="Kembali ke Dongeng"#', $html);
    }
}
