<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
            ->assertSee('data-tts-speed', false)
            ->assertSee('/a/js/jd-tts.js?v=', false)
            ->assertSee('<div class="news-body" data-tts-body>', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'data-tts-body'), strpos($html, 'data-jd-tts'));
        $this->assertGreaterThan(strpos($html, 'class="news-figure"'), strpos($html, 'data-jd-tts'));
        $this->assertSame(1, substr_count($html, 'data-jd-tts '));
    }

    public function test_bedtime_story_renders_listen_player_with_story_language(): void
    {
        $html = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk()
            ->assertSee('data-jd-tts data-kind="cerita" data-lang="en"', false)
            ->assertSee('Dengarkan cerita')
            ->assertSee('/a/js/jd-tts.js?v=', false)
            ->assertSee('data-tts-body', false)
            ->assertSee('<p data-tts-item>&ldquo;', false)
            ->getContent();

        $this->assertLessThan(strpos($html, 'data-tts-body'), strpos($html, 'data-jd-tts'));
    }
}
