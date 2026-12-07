<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\NewsTopic;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Weekly SEO review 7 Dec 2026: <title> without "…", word-boundary descriptions, new Olahraga topic. */
class SeoWeekly1207Test extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const API = 'http://admin.jadidaring.test/api/admin/news';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    /** @return array<string, mixed> */
    private function payload(array $over = []): array
    {
        return array_merge([
            'topic' => 'olahraga',
            'title' => 'Timnas Indonesia menang 2-0 atas Vietnam di Piala AFF',
            'summary' => 'Timnas Indonesia menang 2-0 atas Vietnam pada laga kedua grup Piala AFF.',
            'body' => str_repeat("Paragraf berita olahraga yang cukup panjang untuk lolos validasi.\n\n", 6),
            'sources' => [
                ['title' => 'PSSI', 'url' => 'https://pssi.org/berita/1'],
                ['title' => 'Detik Sport', 'url' => 'https://sport.detik.com/x'],
            ],
            'status' => 'published',
        ], $over);
    }

    public function test_short_title_keeps_the_brand_suffix(): void
    {
        $this->assertSame('Berita Olahraga Terbaru Hari Ini — Jadidaring', Seo::title('Berita Olahraga Terbaru Hari Ini — Jadidaring'));
        $this->assertSame('Halo Dunia', Seo::title('Halo Dunia'));
    }

    public function test_long_headline_drops_the_suffix_and_is_kept_whole_when_it_fits(): void
    {
        $head = 'Bukan Gus Baha Rembang, yang Wafat 30 November Sekretaris PWNU DKI';
        $this->assertSame($head, Seo::title($head.' — Jadidaring'));
    }

    public function test_very_long_headline_is_cut_at_a_word_without_ellipsis_or_dangling_word(): void
    {
        $t = Seo::title('Gus Baha yang Wafat 30 November Ternyata Sekretaris PWNU DKI, Bukan Ulama Rembang — Jadidaring');
        $this->assertSame('Gus Baha yang Wafat 30 November Ternyata Sekretaris PWNU DKI', $t);

        $t = Seo::title('Prabowo Resmikan Jembatan Baru di Kalimantan Timur dan Janji Bangun Jalan Tol untuk Warga — Jadidaring');
        $this->assertStringNotContainsString('…', $t);
        $this->assertLessThanOrEqual(Seo::TITLE_HEAD_MAX, mb_strlen($t));
        $last = mb_strtolower((string) last(explode(' ', $t)));
        $this->assertNotContains($last, ['dan', 'di', 'untuk', 'yang']);
        $this->assertStringStartsWith($t, 'Prabowo Resmikan Jembatan Baru di Kalimantan Timur dan Janji Bangun Jalan Tol untuk Warga');

        $t = Seo::title('Harga Emas Antam Hari Ini Naik Tajam: Cek Rincian Lengkap per Gram dan Buyback Terbaru — Jadidaring');
        $this->assertDoesNotMatchRegularExpression('/[,:;—–-]$/u', $t);
    }

    public function test_long_headline_prefers_a_clause_break_over_stopping_inside_a_name(): void
    {
        $this->assertSame('Persebaya Pecat Bernardo Tavares Usai Kalah 1-3 dari Persib',
            Seo::title('Persebaya Pecat Bernardo Tavares Usai Kalah 1-3 dari Persib, Uston Nawawi Jadi Caretaker — Jadidaring'));
        // A clause break too early (under ~55% of the room) is ignored in favour of a word cut.
        $this->assertSame('PSS Sleman Tekuk Persita 3-2, Pendekar Cisadane Gagal Gusur',
            Seo::title('PSS Sleman Tekuk Persita 3-2, Pendekar Cisadane Gagal Gusur Persija dari Puncak — Jadidaring'));
    }

    public function test_description_ends_at_a_sentence_or_a_whole_word(): void
    {
        $two = 'Kalimat pertama ini cukup panjang untuk mengisi lebih dari separuh ruang deskripsi yang tersedia di hasil pencarian. Kalimat kedua terlalu panjang untuk muat lagi di sini.';
        $this->assertSame('Kalimat pertama ini cukup panjang untuk mengisi lebih dari separuh ruang deskripsi yang tersedia di hasil pencarian.', Seo::description($two));

        $words = str_repeat('Indonesia Raya ', 20);
        $d = Seo::description($words);
        $this->assertLessThanOrEqual(155, mb_strlen($d));
        $this->assertMatchesRegularExpression('/(Indonesia|Raya)…$/u', $d);
    }

    public function test_article_page_title_is_the_whole_headline_and_og_title_keeps_the_brand(): void
    {
        $this->postJson(self::API.'/articles', $this->payload(['topic' => 'sosmed', 'title' => 'Bukan Gus Baha Rembang, yang Wafat 30 November Sekretaris PWNU DKI']), $this->key())->assertCreated();
        $a = Article::query()->firstOrFail();
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();

        $this->assertStringContainsString('<title>Bukan Gus Baha Rembang, yang Wafat 30 November Sekretaris PWNU DKI</title>', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Bukan Gus Baha Rembang, yang Wafat 30 November Sekretaris PWNU DKI — Jadidaring">', $html);
    }

    public function test_olahraga_topic_exists_and_the_api_accepts_it(): void
    {
        $topic = NewsTopic::query()->find('olahraga');
        $this->assertNotNull($topic);
        $this->assertSame('Olahraga', $topic->name);
        $this->assertTrue((bool) $topic->enabled);
        $this->getJson(self::API.'/topics', $this->key())->assertOk()->assertJsonFragment(['slug' => 'olahraga']);

        $res = $this->postJson(self::API.'/articles', $this->payload(), $this->key())->assertCreated();
        $this->assertSame('olahraga', $res->json('article.topic'));
        $this->assertStringStartsWith('/berita/olahraga/', Article::query()->firstOrFail()->url());
    }

    public function test_empty_olahraga_page_has_intro_latest_news_noindex_and_is_not_in_the_sitemap(): void
    {
        $this->postJson(self::API.'/articles', $this->payload(['topic' => 'teknologi', 'title' => 'Laravel merilis pembaruan keamanan penting']), $this->key())->assertCreated();

        $html = $this->get(self::SITE.'/berita/olahraga')->assertOk()->getContent();
        $this->assertStringContainsString('Berita olahraga terbaru hari ini dari Jadidaring', $html);
        $this->assertStringContainsString('Berita olahraga segera hadir', $html);
        $this->assertStringContainsString('Laravel merilis pembaruan keamanan penting', $html);
        $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
        $this->assertStringContainsString('"@type":"BreadcrumbList"', $html);
        $this->assertStringContainsString('"name":"Olahraga","item":"https://jadidaring.test/berita/olahraga"', $html);

        $this->assertStringNotContainsString('/berita/olahraga<', $this->get(self::SITE.'/sitemap.xml')->getContent());
    }

    public function test_olahraga_with_an_article_is_indexable_in_nav_and_in_the_sitemap(): void
    {
        $this->postJson(self::API.'/articles', $this->payload(), $this->key())->assertCreated();

        $html = $this->get(self::SITE.'/berita/olahraga')->assertOk()->getContent();
        $this->assertStringNotContainsString('noindex', $html);
        $this->assertStringContainsString('Timnas Indonesia menang 2-0', $html);
        $this->assertStringContainsString('<title>Berita Olahraga Terbaru Hari Ini — Jadidaring</title>', $html);

        $this->get(self::SITE.'/')->assertSee('href="/berita/olahraga"', false);
        $this->get(self::SITE.'/berita')->assertSee('/berita/olahraga', false);
        $this->get(self::SITE.'/sitemap.xml')->assertSee('https://jadidaring.test/berita/olahraga<', false);

        $a = Article::query()->firstOrFail();
        $article = $this->get(self::SITE.$a->url())->assertOk()->getContent();
        $this->assertStringContainsString('"name":"Olahraga","item":"https://jadidaring.test/berita/olahraga"', $article);
    }

    public function test_old_sports_articles_are_not_moved(): void
    {
        $this->postJson(self::API.'/articles', $this->payload(['topic' => 'sosmed', 'title' => 'F1 Abu Dhabi ramai dibahas warganet']), $this->key())->assertCreated();
        $a = Article::query()->firstOrFail();
        $this->get(self::SITE.$a->url())->assertOk();
        $this->assertStringStartsWith('/berita/sosmed/', $a->url());
    }
}
