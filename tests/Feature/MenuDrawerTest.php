<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use App\Services\NewsCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Level-1 pages show the top-left Menu (≡) button + slide-in drawer (with Install App); deeper pages keep the up-link only. */
class MenuDrawerTest extends TestCase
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

    public function test_level_one_pages_show_menu_button_and_drawer_with_install_app(): void
    {
        foreach (['/', '/berita', '/game', '/komunitas', '/bed-time-stories', '/id/dongeng', '/masuk', '/tentang'] as $path) {
            $html = $this->html($path);
            $this->assertStringContainsString('class="clay-header__menu" data-jd-menu-open', $html, $path);
            $this->assertStringContainsString('id="jd-menu"', $html, $path);
            $this->assertStringContainsString('data-jd-install', $html, $path);
            $this->assertStringContainsString('js/jd-menu.js', $html, $path);
            $this->assertStringContainsString("addEventListener('beforeinstallprompt'", $html, $path);
            $this->assertStringNotContainsString('data-nav-up', $html, $path);
            foreach (['/notifikasi', '/tentang', '/kontak', '/kebijakan-privasi', '/kebijakan-koreksi'] as $href) {
                $this->assertStringContainsString('href="'.$href.'" class="jd-menu__link"', $html, $path.' '.$href);
            }
        }
    }

    public function test_menu_links_point_to_existing_pages(): void
    {
        foreach (['/notifikasi', '/tentang', '/kontak', '/kebijakan-privasi', '/kebijakan-koreksi'] as $href) {
            $this->get(self::SITE.$href)->assertOk();
        }
    }

    public function test_indonesian_menu_labels(): void
    {
        $html = $this->html('/id/dongeng');
        foreach (['Install Aplikasi', 'Aplikasi sudah terpasang', 'Notifikasi', 'Tentang', 'Kontak', 'Kebijakan Privasi', 'Kebijakan Koreksi', 'Tambahkan ke Layar Utama'] as $label) {
            $this->assertStringContainsString($label, $html, $label);
        }
        $this->assertStringNotContainsString('Install App<', $html);
    }

    public function test_english_bedtime_page_renders_english_menu_labels(): void
    {
        $html = $this->html('/bed-time-stories');
        foreach (['Install App', 'App installed', 'Notifications', 'About', 'Contact', 'Privacy policy', 'Corrections policy', 'Add to Home Screen'] as $label) {
            $this->assertStringContainsString($label, $html, $label);
        }
        $this->assertStringNotContainsString('Install Aplikasi', $html);
        $this->assertStringNotContainsString('Kebijakan Privasi</span>', $html);
    }

    public function test_deeper_pages_keep_back_link_and_have_no_menu(): void
    {
        Article::query()->create([
            'topic' => 'olahraga',
            'slug' => 'uji-menu',
            'title' => 'Uji Menu Artikel',
            'summary' => 'Ringkasan artikel untuk menguji menu.',
            'body' => "Paragraf pertama.\n\nParagraf kedua.",
            'sources' => [['url' => 'https://contoh.example/a', 'title' => 'Sumber A', 'domain' => 'contoh.example']],
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
        NewsCache::bump();

        foreach (['/berita/olahraga/uji-menu', '/bed-time-stories/the-bundle-of-sticks', '/id/dongeng/seikat-ranting', '/berita/olahraga'] as $path) {
            $html = $this->html($path);
            $this->assertStringContainsString('data-nav-up', $html, $path);
            $this->assertStringNotContainsString('data-jd-menu-open', $html, $path);
            $this->assertStringNotContainsString('id="jd-menu"', $html, $path);
            $this->assertStringNotContainsString('js/jd-menu.js', $html, $path);
        }
    }
}
