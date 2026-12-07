<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClayPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_render_on_the_bare_host(): void
    {
        foreach (['/', '/berita', '/berita/politik', '/berita/teknologi', '/game', '/komunitas', '/syarat-ketentuan'] as $path) {
            $this->get('http://jadidaring.test'.$path)->assertOk()->assertSee('Jadidaring', false);
        }

        $this->get('http://jadidaring.test/berita/unknown')->assertNotFound();
        $this->get('http://jadidaring.test/showcase')->assertNotFound();
    }

    public function test_home_shows_news_empty_state(): void
    {
        $this->get('http://jadidaring.test/')->assertOk()->assertSee('Berita segera hadir', false);
    }

    public function test_game_hub_lists_only_live_games(): void
    {
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'ulartangga', 'html' => '<html><head><title>Ular Tangga Seru</title></head></html>']);
        CompanyProfile::factory()->game()->create(['subdomain' => 'draftgame']);
        CompanyProfile::factory()->game()->published()->expired()->create(['subdomain' => 'oldgame']);
        CompanyProfile::factory()->published()->create(['subdomain' => 'toko']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'gamehub']);

        foreach (['views', 'new', 'az', 'bogus'] as $sort) {
            $response = $this->get('http://jadidaring.test/game?sort='.$sort)->assertOk();
            $response->assertSee('/game/ulartangga', false);
            $response->assertDontSee('/game/draftgame', false);
            $response->assertDontSee('/game/oldgame', false);
            $response->assertDontSee('/game/toko', false);
            $response->assertDontSee('/game/gamehub', false);
        }
    }

    public function test_game_hub_pins_drawquarium_and_langitbersama_on_top_for_every_sort(): void
    {
        config(['games.pinned' => ['drawquarium', 'langitbersama'], 'singlepage.git_games' => '']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'langitbersama', 'created_at' => now()->subDays(30), 'html' => '<html><head><title>Langit Bersama</title></head></html>']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium', 'created_at' => now()->subDays(20), 'html' => '<html><head><title>Drawquarium</title></head></html>']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'aaagame', 'created_at' => now(), 'html' => '<html><head><title>Aaa Balap</title><meta name="description" content="Balapan mobil seru"></head></html>']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'ulartangga', 'created_at' => now()->subDay(), 'html' => '<html><head><title>Ular Tangga Seru</title></head></html>']);

        foreach (['views', 'new', 'az'] as $sort) {
            $html = $this->get('http://jadidaring.test/game?sort='.$sort)->assertOk()->getContent();
            preg_match_all('#href="/game/([a-z0-9-]+)" class="game-card#', $html, $m);
            $this->assertSame(['drawquarium', 'langitbersama'], array_slice($m[1], 0, 2), "sort={$sort}");
            $this->assertStringContainsString('Disematkan', $html);
        }
        $this->assertMatchesRegularExpression('#<img src="/images/games/drawquarium\.webp\?v=\d+"[^>]*loading="eager"#', $html);
        $this->assertMatchesRegularExpression('#<img src="/images/games/ulartangga\.webp\?v=\d+"[^>]*loading="lazy"#', $html);
    }

    public function test_game_hub_search_filters_by_title_description_and_slug(): void
    {
        config(['games.pinned' => ['drawquarium', 'langitbersama'], 'singlepage.git_games' => '']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium', 'html' => '<html><head><title>Drawquarium</title><meta name="description" content="Gambar ikan bareng"></head></html>']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'aaagame', 'html' => '<html><head><title>Aaa Balap</title><meta name="description" content="Balapan mobil seru"></head></html>']);

        $this->get('http://jadidaring.test/game?q=mobil')->assertOk()
            ->assertSee('/game/aaagame', false)->assertDontSee('/game/drawquarium"', false)
            ->assertSee('1 game cocok', false)->assertSee('noindex', false);
        $this->get('http://jadidaring.test/game?q=IKAN+gambar')->assertOk()
            ->assertSee('/game/drawquarium', false)->assertDontSee('/game/aaagame', false);
        $this->get('http://jadidaring.test/game?q=aaagame&sort=az')->assertOk()->assertSee('/game/aaagame', false);
        $this->get('http://jadidaring.test/game?q=tidakada')->assertOk()->assertSee('Game belum ketemu', false);
        $this->get('http://jadidaring.test/game')->assertOk()->assertSee('id="game-q"', false);
    }

    public function test_sitemap_and_robots_use_the_bare_host(): void
    {
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'ulartangga']);
        CompanyProfile::factory()->game()->create(['subdomain' => 'draftgame']);
        \App\Models\Article::query()->create([
            'topic' => 'saham', 'slug' => 'saham-tes-isi', 'title' => 'Berita Saham Tes', 'summary' => 's', 'body' => 'b',
            'status' => 'published', 'sources' => [['name' => 'a', 'url' => 'https://a.test'], ['name' => 'b', 'url' => 'https://b.test']], 'published_at' => now()->subMinute(),
        ]); // a topic page is indexable and in the sitemap once it has an article

        $this->get('http://jadidaring.test/sitemap.xml')
            ->assertOk()
            ->assertSee('https://jadidaring.test/game/ulartangga', false)
            ->assertSee('https://jadidaring.test/berita/saham', false)
            ->assertDontSee('draftgame', false);

        $this->get('http://jadidaring.test/robots.txt')
            ->assertOk()
            ->assertSee('Sitemap: https://jadidaring.test/sitemap.xml', false);
    }

    public function test_www_redirects_to_the_bare_host_and_health_stays_up(): void
    {
        $this->get('http://www.jadidaring.test/berita?x=1')->assertStatus(301)->assertRedirect('http://jadidaring.test/berita?x=1');
        $this->get('http://www.jadidaring.test/up')->assertOk();
    }

    public function test_retired_subdomains_and_gamehub_are_not_found(): void
    {
        $this->get('http://anything.jadidaring.test/')->assertNotFound();
        $this->get('http://jadidaring.test/gamehub')->assertNotFound();
    }
}
