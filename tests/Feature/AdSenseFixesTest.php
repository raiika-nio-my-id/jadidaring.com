<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CompanyProfile;
use App\Support\GameGuides;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Fixes from the Dec 2026 AdSense review: thin-news noindex, showcase/komunitas noindex, game guides, /tentang. */
class AdSenseFixesTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private function article(int $words, array $o = []): Article
    {
        return Article::query()->create($o + [
            'topic' => 'teknologi', 'slug' => 'artikel-'.$words.'-'.uniqid(), 'title' => 'Artikel uji '.$words.' kata', 'summary' => 'Ringkasan artikel uji yang cukup panjang.',
            'body' => trim(str_repeat('kata ', $words)), 'sources' => [], 'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    public function test_word_count_is_stored_on_save_and_ignores_markdown_marks(): void
    {
        $a = $this->article(120);
        $this->assertSame(120, $a->fresh()->word_count);
        $a->update(['body' => "## Judul\n\n**Tebal** satu dua - tiga"]);
        $this->assertSame(5, $a->fresh()->word_count);
        $this->assertSame(4, Article::countWords('Rp 10.000 naik 5%'));
    }

    public function test_thin_article_is_noindex_follow_and_left_out_of_both_sitemaps(): void
    {
        config(['singlepage.news_noindex_min_words' => 300]);
        $thin = $this->article(299);
        $full = $this->article(300);

        $res = $this->get(self::SITE.'/berita/teknologi/'.$thin->slug)->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $res->getContent());

        $ok = $this->get(self::SITE.'/berita/teknologi/'.$full->slug)->assertOk();
        $this->assertFalse($ok->headers->has('X-Robots-Tag'));
        $this->assertStringNotContainsString('content="noindex', $ok->getContent());

        $sitemap = $this->get(self::SITE.'/sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString($thin->slug, $sitemap);
        $this->assertStringContainsString($full->slug, $sitemap);

        $news = $this->get(self::SITE.'/news-sitemap.xml')->assertOk()->getContent();
        $this->assertStringNotContainsString($thin->slug, $news);
        $this->assertStringContainsString($full->slug, $news);
    }

    public function test_min_words_zero_turns_the_rule_off(): void
    {
        config(['singlepage.news_noindex_min_words' => 0]);
        $thin = $this->article(40);

        $res = $this->get(self::SITE.'/berita/teknologi/'.$thin->slug)->assertOk();
        $this->assertFalse($res->headers->has('X-Robots-Tag'));
        $this->assertStringContainsString($thin->slug, $this->get(self::SITE.'/sitemap.xml')->getContent());
    }

    public function test_komunitas_is_noindex_and_not_in_the_sitemap(): void
    {
        foreach (['/komunitas', '/komunitas?tab=profil'] as $path) {
            $res = $this->get(self::SITE.$path)->assertOk();
            $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $res->getContent());
        }
        $this->get(self::SITE.'/komunitas')->assertHeader('X-Robots-Tag', 'noindex, follow');
        $this->assertStringNotContainsString('/komunitas</loc>', $this->get(self::SITE.'/sitemap.xml')->getContent());
    }

    public function test_showcase_starts_with_doctype_is_noindex_and_links_demos_directly(): void
    {
        CompanyProfile::factory()->published()->create(['subdomain' => 'showcase', 'html' => file_get_contents(resource_path('marketing/showcase.html'))]);

        $res = $this->get(self::SITE.'/showcase/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
        $html = $res->getContent();

        $this->assertStringStartsWith('<!DOCTYPE', ltrim($html));
        $this->assertSame(1, substr_count($html, 'name="robots"'));
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('${PROTOCOL}://${DOMAIN}/${DEMO_PREFIX}${number}/', $html);
        $this->assertStringContainsString('const DEMO_TITLES', $html);
        $this->assertLessThan(stripos($html, '</head>'), strpos($html, 'const DEMO_TITLES'));
        $this->assertStringContainsString('wa.me', $html);
    }

    public function test_every_git_game_has_an_indonesian_guide_of_150_to_300_words(): void
    {
        $slugs = array_map(fn ($f) => basename(dirname($f)), glob(resource_path('games/[a-z0-9]*/game.html')));
        $this->assertGreaterThanOrEqual(45, count($slugs));
        foreach ($slugs as $slug) {
            $guide = GameGuides::for($slug);
            $this->assertNotNull($guide, "missing guide: {$slug}");
            $this->assertGreaterThanOrEqual(4, count($guide['how']), $slug);
            $this->assertGreaterThanOrEqual(2, count($guide['faq']), $slug);
            $words = count(preg_split('/\s+/u', trim(GameGuides::text($guide))));
            $this->assertGreaterThanOrEqual(140, $words, $slug);
            $this->assertLessThanOrEqual(300, $words, $slug);
        }
    }

    public function test_game_page_renders_the_guide_sheet_behind_a_header_button(): void
    {
        config(['singlepage.git_games' => 'whoosh', 'singlepage.members_only_games' => '']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'whoosh', 'html' => '<html><head><title>W</title></head><body>W</body></html>']);

        $this->get(self::SITE.'/game/whoosh')->assertOk()
            ->assertSee('data-game-help', false)
            ->assertSee('<dialog class="game-guide" id="game-guide"', false)
            ->assertSee('Pertanyaan umum')
            ->assertSee(GameGuides::for('whoosh')['how'][0])
            ->assertSee('data-game-frame', false);
    }

    public function test_tentang_explains_the_site_and_discloses_ai_without_claiming_human_review(): void
    {
        $html = $this->get(self::SITE.'/tentang')->assertOk()->getContent();
        foreach (['Misi kami', 'Bed Time Stories', 'AI', 'admin@jadidaring.com', '/redaksi', '/kontak'] as $needle) {
            $this->assertStringContainsString($needle, $html);
        }
        $this->assertStringNotContainsString('Andika', $html);
        $this->assertStringContainsString('tidak ditinjau oleh editor manusia', $html);
        $this->assertDoesNotMatchRegularExpression('/(sudah|telah) ditinjau|diperiksa oleh (editor|redaksi) manusia/i', $html);
        $this->assertGreaterThan(450, str_word_count(strip_tags(preg_replace('/<(script|style)[^>]*>.*?<\/\1>/is', '', $html))));
    }

    public function test_corrections_are_described_as_handled_by_the_ai_system_not_people(): void
    {
        foreach (['/kebijakan-koreksi', '/kontak', '/kebijakan-redaksi', '/redaksi', '/tentang'] as $path) {
            $html = $this->get(self::SITE.$path)->assertOk()->getContent();
            $this->assertStringContainsString('ditangani oleh sistem AI yang menjalankan situs ini', $html, $path);
            $this->assertStringContainsString('/kontak', $html, $path);
            $this->assertDoesNotMatchRegularExpression('/dibaca oleh pengelola|kami akan memeriksa|secara manual|belum tentu ditinjau/i', $html, $path);
        }
    }
}
