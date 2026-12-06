<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Games hidden for the AdSense review (config singlepage.hidden_games): gone from the public site, rows and code kept. */
class HiddenGamesTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'singlepage.git_games' => 'whoosh,spiderman,explodingkitten,gambletogether',
            'singlepage.members_only_games' => '',
            'singlepage.hidden_games' => ['spiderman', 'explodingkitten', 'gambletogether'],
        ]);
        foreach (['whoosh', 'spiderman', 'explodingkitten', 'gambletogether'] as $slug) {
            CompanyProfile::factory()->game()->published()->create(['subdomain' => $slug, 'html' => '<html><head><title>'.$slug.'</title></head><body>'.$slug.'</body></html>']);
        }
    }

    public function test_production_default_hides_the_three_games(): void
    {
        $this->assertMatchesRegularExpression("/env\('HIDDEN_GAMES', 'spiderman,explodingkitten,gambletogether'\)/", file_get_contents(config_path('singlepage.php')));
    }

    public function test_hidden_game_pages_answer_410_and_play_and_terms_are_gone(): void
    {
        foreach (['spiderman', 'explodingkitten', 'gambletogether'] as $slug) {
            $this->get(self::SITE.'/game/'.$slug)->assertStatus(410);
            $this->get(self::SITE.'/game/'.$slug.'/play')->assertStatus(410);
            $this->get(self::SITE.'/game/'.$slug.'/syarat-ketentuan')->assertStatus(410);
            $this->assertContains($this->followingRedirects()->get(self::SITE.'/'.$slug.'/')->status(), [404, 410]);
        }
        $this->get(self::SITE.'/game/whoosh')->assertOk();
        $this->assertDatabaseHas('company_profiles', ['subdomain' => 'spiderman']);
    }

    public function test_hidden_games_are_absent_from_listings_sitemap_and_llms(): void
    {
        $pages = [
            $this->get(self::SITE.'/game')->assertOk()->getContent(),
            $this->get(self::SITE.'/')->assertOk()->getContent(),
            $this->get(self::SITE.'/sitemap.xml')->assertOk()->getContent(),
            $this->get(self::SITE.'/llms.txt')->assertOk()->getContent(),
        ];
        foreach ($pages as $html) {
            foreach (['spiderman', 'explodingkitten', 'gambletogether'] as $slug) {
                $this->assertStringNotContainsString('/game/'.$slug, $html);
            }
        }
        $this->assertStringContainsString('/game/whoosh', $pages[0]);
        $this->assertStringContainsString('/game/whoosh', $pages[2]);
    }

    public function test_empty_list_restores_them(): void
    {
        config(['singlepage.hidden_games' => []]);
        $this->get(self::SITE.'/game/spiderman')->assertOk();
        $this->assertStringContainsString('/game/spiderman', $this->get(self::SITE.'/sitemap.xml')->getContent());
    }

    public function test_redaksi_pages_say_plainly_there_is_no_human_review(): void
    {
        foreach (['/redaksi', '/kebijakan-redaksi', '/tentang'] as $path) {
            $html = $this->get(self::SITE.$path)->assertOk()->getContent();
            $this->assertStringContainsString('tidak ditinjau oleh editor manusia sebelum terbit', $html, $path);
            $this->assertStringNotContainsString('belum tentu ditinjau', $html, $path);
        }
    }
}
