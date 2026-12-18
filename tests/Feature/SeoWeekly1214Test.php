<?php

namespace Tests\Feature;

use App\Models\BedtimeStory;
use App\Services\BedtimeCache;
use App\Services\BedtimeImage;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** SEO weekly 14 Dec 2026: Indonesian "Dongeng …" titles on every story page, homepage title, /game og:image, gamehub crawler files. */
class SeoWeekly1214Test extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const BASE = 'https://jadidaring.test';

    private const API = 'http://jadidaring.test/api/admin/bedtime-stories';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(storage_path('app/bedtime-img'));
        parent::tearDown();
    }

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    private function translate(string $slug = 'the-town-musicians-of-bremen', string $titleId = 'Musisi Kota Bremen'): BedtimeStory
    {
        $story = BedtimeStory::query()->where('slug', $slug)->first() ?? BedtimeStory::query()->create([
            'title' => 'The Town Musicians of Bremen', 'slug' => $slug, 'author' => 'Brothers Grimm', 'adapter' => 'Dongeng Anak Kecil', 'language' => 'en',
            'body' => "A donkey set out for Bremen.\n\nHe met a dog, a cat and a rooster.", 'status' => 'published', 'published_at' => now()->subDay(),
        ]);
        $story->update([
            'title_id' => $titleId,
            'body_id' => "Seekor keledai berangkat ke Bremen.\n\nIa bertemu anjing, kucing, dan ayam jantan.",
            'summary_id' => 'Empat hewan tua yang dibuang pemiliknya berjalan ke Bremen dan menemukan rumah baru.',
        ]);
        BedtimeCache::bump();

        return $story->fresh();
    }

    public function test_english_story_page_shows_only_the_english_title(): void
    {
        $story = $this->translate();
        $this->assertSame('Dongeng Musisi Kota Bremen', $story->title_id);
        $this->assertSame('musisi-kota-bremen', $story->slug_id);

        $html = $this->get(self::SITE.'/bed-time-stories/the-town-musicians-of-bremen')->assertOk()->getContent();

        $this->assertStringContainsString('<title>The Town Musicians of Bremen (English) — Jadidaring</title>', $html);
        $this->assertMatchesRegularExpression('#<h1 class="clay-section__title"\s+lang="en"[^>]*>The Town Musicians of Bremen</h1>#', $html);
        $this->assertStringNotContainsString('class="bedtime-subtitle"', $html);
        $main = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        $this->assertStringNotContainsString('Dongeng Musisi Kota Bremen', $main);
        $this->assertStringContainsString('<link rel="canonical" href="'.self::BASE.'/bed-time-stories/the-town-musicians-of-bremen">', $html);
        $this->assertStringContainsString('<link rel="alternate" hreflang="id" href="'.self::BASE.'/id/dongeng/musisi-kota-bremen">', $html);

        preg_match('#<meta name="description" content="([^"]*)"#', $html, $m);
        $this->assertStringStartsWith('The Town Musicians of Bremen by Brothers Grimm', html_entity_decode($m[1]));
        $this->assertLessThanOrEqual(Seo::DESCRIPTION_MAX, mb_strlen(html_entity_decode($m[1])));
        $this->assertStringContainsString('og:title" content="The Town Musicians of Bremen (English) — Jadidaring"', $html);
    }

    public function test_indonesian_page_has_its_own_title_and_meta_so_the_pair_is_not_duplicated(): void
    {
        $this->translate();

        $id = $this->get(self::SITE.'/id/dongeng/musisi-kota-bremen')->assertOk()->getContent();
        $en = $this->get(self::SITE.'/bed-time-stories/the-town-musicians-of-bremen')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Dongeng Musisi Kota Bremen — Jadidaring</title>', $id);
        $this->assertMatchesRegularExpression('#<h1 class="clay-section__title"\s+lang="id"[^>]*>Dongeng Musisi Kota Bremen</h1>#', $id);
        $this->assertStringNotContainsString('class="bedtime-subtitle"', $id);
        $this->assertStringContainsString('<meta name="description" content="Empat hewan tua yang dibuang pemiliknya berjalan ke Bremen dan menemukan rumah baru.">', $id);
        $this->assertStringContainsString('<link rel="canonical" href="'.self::BASE.'/id/dongeng/musisi-kota-bremen">', $id);

        foreach ([$id, $en] as $html) {
            $this->assertStringContainsString('hreflang="en" href="'.self::BASE.'/bed-time-stories/the-town-musicians-of-bremen"', $html);
            $this->assertStringContainsString('hreflang="id" href="'.self::BASE.'/id/dongeng/musisi-kota-bremen"', $html);
        }

        preg_match('#<title>(.*?)</title>#', $id, $a);
        preg_match('#<title>(.*?)</title>#', $en, $b);
        $this->assertNotSame($a[1], $b[1]);
    }

    public function test_story_with_only_an_indonesian_title_shows_the_english_title_on_the_english_page(): void
    {
        $story = BedtimeStory::query()->where('slug', 'the-lion-and-the-mouse')->firstOrFail();
        $story->update(['title_id' => 'Singa dan Tikus', 'body_id' => null]);
        BedtimeCache::bump();

        $this->assertFalse($story->fresh()->hasTranslation());
        $html = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk()->getContent();

        $this->assertStringContainsString('<title>The Lion and the Mouse (English) — Jadidaring</title>', $html);
        $this->assertStringContainsString('>The Lion and the Mouse</h1>', $html);
        $this->assertStringNotContainsString('>Dongeng Singa dan Tikus</h1>', $html);
        $this->assertStringNotContainsString('class="bedtime-subtitle"', $html);
        $this->assertStringNotContainsString('hreflang="id"', $html);
        $this->assertStringNotContainsString('class="bt-lang"', $html);
        $this->get(self::SITE.'/id/dongeng/singa-dan-tikus')->assertNotFound();
    }

    public function test_listing_cards_show_only_the_title_of_the_page_language(): void
    {
        $this->translate();

        $html = $this->get(self::SITE.'/id/dongeng')->assertOk()->getContent();
        $this->assertStringContainsString('<h2>Dongeng Musisi Kota Bremen</h2>', $html);
        $this->assertStringNotContainsString('<p class="news-card__sub"', $html);
        $idMain = substr($html, strpos($html, '<main'), strpos($html, '</main>') - strpos($html, '<main'));
        $this->assertStringNotContainsString('>The Town Musicians of Bremen<', $idMain);

        // The English listing is English only (Andika, 16 Dec): English title, no Indonesian subtitle.
        $en = $this->get(self::SITE.'/bed-time-stories')->assertOk()->getContent();
        $this->assertStringContainsString('<h2>The Town Musicians of Bremen</h2>', $en);
        $this->assertStringNotContainsString('<h2>Dongeng Musisi Kota Bremen</h2>', $en);
        $this->assertStringNotContainsString('<p class="news-card__sub"', $en);
    }

    public function test_api_stores_a_dongeng_title_and_a_title_without_translation(): void
    {
        $base = ['title' => 'The Selfish Giant', 'author' => 'Oscar Wilde', 'body' => 'Every afternoon the children went to play in the giant garden.'];

        $with = $this->postJson(self::API, $base + [
            'title_id' => 'Raksasa yang Egois',
            'body_id' => 'Setiap sore anak-anak bermain di taman raksasa itu.',
        ], $this->key())->assertCreated();
        $with->assertJsonPath('story.title_id', 'Dongeng Raksasa yang Egois');
        $with->assertJsonPath('story.slug_id', 'raksasa-yang-egois');

        $only = $this->postJson(self::API, ['title' => 'The Happy Prince', 'title_id' => 'Kisah Pangeran Bahagia'] + $base, $this->key())->assertCreated();
        $only->assertJsonPath('story.title_id', 'Dongeng Pangeran Bahagia');
        $only->assertJsonPath('story.has_translation', false);
        $only->assertJsonPath('story.slug_id', null);

        $this->postJson(self::API, ['title' => 'The Giant', 'slug' => 'the-giant', 'body_id' => 'Isi saja.'] + $base, $this->key())
            ->assertStatus(422)->assertJsonValidationErrors('title_id');
    }

    public function test_dongeng_title_normalisation(): void
    {
        $this->assertSame('Dongeng Singa dan Tikus', BedtimeStory::dongengTitle('Singa dan Tikus'));
        $this->assertSame('Dongeng Peter Rabbit', BedtimeStory::dongengTitle('Kisah Peter Rabbit'));
        $this->assertSame('Dongeng Musisi Kota Bremen', BedtimeStory::dongengTitle('Dongeng Musisi Kota Bremen'));
        $this->assertSame('Fabel Rubah dan Anggur', BedtimeStory::dongengTitle('Fabel Rubah dan Anggur'));
        $this->assertSame('Musisi Kota Bremen', BedtimeStory::stripTitleWord('Dongeng Musisi Kota Bremen'));
    }

    public function test_every_story_has_an_indonesian_title_after_the_migration(): void
    {
        $this->assertGreaterThan(0, BedtimeStory::query()->count());
        $this->assertSame(0, BedtimeStory::query()->where(fn ($q) => $q->whereNull('title_id')->orWhere('title_id', ''))->count());
        $this->assertSame(0, BedtimeStory::query()->where('title_id', 'not like', 'Dongeng %')->where('title_id', 'not like', 'Fabel %')->count());
    }

    public function test_home_title_is_exact_with_matching_og_and_twitter_titles(): void
    {
        $title = 'Jadidaring: Berita Terkini Hari Ini & Game Gratis Online';
        $this->assertSame(56, mb_strlen($title));
        $html = $this->get(self::SITE.'/')->assertOk()->getContent();

        $this->assertStringContainsString('<title>Jadidaring: Berita Terkini Hari Ini &amp; Game Gratis Online</title>', $html);
        $this->assertStringContainsString('<meta property="og:title" content="Jadidaring: Berita Terkini Hari Ini &amp; Game Gratis Online">', $html);
        $this->assertStringContainsString('<meta name="twitter:title" content="Jadidaring: Berita Terkini Hari Ini &amp; Game Gratis Online">', $html);
    }

    public function test_game_page_has_og_and_twitter_image(): void
    {
        $html = $this->get(self::SITE.'/game')->assertOk()->getContent();

        $this->assertStringContainsString('<meta property="og:image" content="'.self::BASE.'/og-gamehub.jpg">', $html);
        $this->assertStringContainsString('<meta name="twitter:image" content="'.self::BASE.'/og-gamehub.jpg">', $html);
        $this->assertStringContainsString('<meta name="twitter:card" content="summary_large_image">', $html);
        $this->assertSame([1200, 630], array_slice(getimagesize(public_path('og-gamehub.jpg')), 0, 2));
    }

    public function test_gamehub_crawler_files_redirect_to_the_main_host_and_other_paths_still_go_to_game(): void
    {
        $this->get('http://gamehub.jadidaring.test/robots.txt')->assertStatus(301)->assertRedirect('https://jadidaring.test/robots.txt');
        $this->get('http://gamehub.jadidaring.test/sitemap.xml')->assertStatus(301)->assertRedirect('https://jadidaring.test/sitemap.xml');
        $this->get('http://gamehub.jadidaring.test/')->assertStatus(301)->assertRedirect('https://jadidaring.test/game');
        $this->get('http://gamehub.jadidaring.test/apa-saja')->assertStatus(301)->assertRedirect('https://jadidaring.test/game');
    }
}
