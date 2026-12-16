<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Reading-page chrome: listen player, share row, clay back button. */
class TtsPlayerTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    public function test_news_article_renders_listen_player_above_the_body(): void
    {
        $a = Article::query()->create([
            'topic' => 'teknologi', 'slug' => 'artikel-tts-uji', 'title' => 'Artikel uji suara', 'summary' => 'Ringkasan artikel uji suara.',
            'body' => "Poin penting\n- Satu\n- Dua\n\nParagraf pertama yang cukup panjang untuk dibaca.", 'sources' => [], 'status' => 'published', 'published_at' => now()->subHour(),
        ]);

        $html = $this->get(self::SITE.'/berita/teknologi/'.$a->slug)->assertOk()
            ->assertSee('data-jd-tts data-kind="artikel" data-lang="id"', false)
            ->assertSee('Dengarkan artikel')
            ->assertSee('data-tts-stop', false)
            ->assertSee('data-tts-prev aria-label="Bagian sebelumnya"', false)
            ->assertSee('data-tts-mode="full" aria-pressed="true">Lengkap</button>', false)
            ->assertSee('data-tts-mode="kp" aria-pressed="false">Poin penting</button>', false)
            ->assertSee('data-tts-next aria-label="Bagian selanjutnya"', false)
            ->assertSee('<select data-tts-speed>', false)
            ->assertSee('/a/js/jd-tts.js?v=', false)
            ->assertSee('<div class="news-body" data-tts-body>', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'data-tts-body'), strpos($html, 'data-jd-tts'));
        $this->assertGreaterThan(strpos($html, 'class="news-figure"'), strpos($html, 'data-jd-tts'));
        $this->assertSame(1, substr_count($html, 'data-jd-tts '));
        foreach (['0.5' => '0,5×', '0.75' => '0,75×', '1.5' => '1,5×', '2' => '2×', '3' => '3×'] as $v => $label) {
            $this->assertStringContainsString('<option value="'.$v.'">'.$label.'</option>', $html);
        }
        $this->assertStringContainsString('<option value="1" selected>1×</option>', $html);
        $this->assertSame(6, preg_match_all('/<option value="[0-9.]+"/', $html));

        $this->assertShareRow($html, 'https://'.config('singlepage.base_domain').'/berita/teknologi/artikel-tts-uji', 'article', $a->id);
    }

    public function test_bedtime_story_renders_listen_player_with_story_language(): void
    {
        $html = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk()
            ->assertSee('data-jd-tts data-kind="cerita" data-lang="en" data-ui="en"', false)
            ->assertSee('Listen to the story')
            ->assertDontSee('data-tts-modes', false)
            ->assertSee('/a/js/jd-tts.js?v=', false)
            ->assertSee('data-tts-body', false)
            ->assertSee('<p data-tts-item>&ldquo;', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'data-tts-body'), strpos($html, 'data-jd-tts'));

        $id = \App\Models\BedtimeStory::query()->where('slug', 'the-lion-and-the-mouse')->value('id');
        $this->assertShareRow($html, 'https://'.config('singlepage.base_domain').'/bed-time-stories/the-lion-and-the-mouse', 'bedtime_story', $id);
    }

    public function test_mode_choice_is_hidden_when_the_article_has_no_key_points(): void
    {
        $a = Article::query()->create([
            'topic' => 'teknologi', 'slug' => 'artikel-tanpa-poin', 'title' => 'Artikel tanpa poin', 'summary' => 'Ringkasan.',
            'body' => "Paragraf pertama.\n\nParagraf kedua.", 'sources' => [], 'status' => 'published', 'published_at' => now()->subHour(),
        ]);

        $this->get(self::SITE.'/berita/teknologi/'.$a->slug)->assertOk()
            ->assertSee('data-jd-tts', false)
            ->assertDontSee('data-tts-modes', false);
    }

    public function test_back_button_has_full_clay_shadow_and_pressed_state(): void
    {
        $css = (string) file_get_contents(public_path('css/clay.css'));
        $this->assertMatchesRegularExpression('/\.news-back \{[^}]*box-shadow: var\(--clay-out\), var\(--clay-in\)/', $css);
        $this->assertMatchesRegularExpression('/\.news-back:active \{[^}]*box-shadow: var\(--clay-pressed\)/', $css);
        $this->assertStringNotContainsString('.news-share', $css);
    }

    private function assertShareRow(string $html, string $url, string $type, int $id): void
    {
        $this->assertStringContainsString('data-jd-share data-url="'.$url.'"', $html);
        $this->assertStringContainsString('data-share-native', $html);
        $this->assertStringContainsString("typeof navigator.share==='function'", $html);
        $this->assertStringContainsString('https://wa.me/?text='.urlencode($url), $html);
        $this->assertStringContainsString('https://twitter.com/intent/tweet?url='.urlencode($url), $html);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.urlencode($url), $html);
        $this->assertMatchesRegularExpression('#<span data-share-copy-label>(Salin tautan|Copy link)</span>#', $html);
        $this->assertStringContainsString('/a/js/jd-share.js?v=', $html);
        foreach (['native', 'whatsapp', 'x', 'facebook', 'copy_link'] as $m) {
            $this->assertStringContainsString('data-jd-params="'.e(json_encode(['method' => $m, 'content_type' => $type, 'item_id' => (string) $id])).'"', $html);
        }
        $this->assertStringNotContainsString('Bagikan: <a', $html);
    }
}
