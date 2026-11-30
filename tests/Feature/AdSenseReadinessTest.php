<?php

namespace Tests\Feature;

use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\AdSense;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdSenseReadinessTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'http://jadidaring.test';

    private const PUB = 'ca-pub-1234567890123456';

    public function test_privacy_policy_has_the_adsense_required_disclosures(): void
    {
        $this->get(self::HOST.'/kebijakan-privasi')->assertOk()
            ->assertSee('Vendor pihak ketiga, termasuk Google, menggunakan cookie untuk menayangkan iklan berdasarkan kunjungan Anda sebelumnya ke situs ini atau ke situs lain.')
            ->assertSee('memungkinkan Google dan mitranya menayangkan iklan')
            ->assertSee('https://www.google.com/settings/ads', false)
            ->assertSee('https://www.aboutads.info/choices/', false)
            ->assertSee('https://policies.google.com/technologies/partner-sites', false)
            ->assertSee('Google Analytics')
            ->assertSee('Web Push')
            ->assertSee('Berhenti langganan')
            ->assertSee('Cookie penting')
            ->assertSee('Preferensi')
            ->assertSee('href="/kontak"', false)
            ->assertSee('mailto:admin@jadidaring.com', false);
    }

    public function test_terms_page_covers_disclaimer_and_ads(): void
    {
        $this->get(self::HOST.'/syarat-ketentuan')->assertOk()
            ->assertSee('Penafian')
            ->assertSee('Batasan tanggung jawab')
            ->assertSee('bukan nasihat profesional atau saran investasi', false)
            ->assertSee('Google AdSense')
            ->assertSee('href="/kebijakan-privasi"', false);
    }

    public function test_footer_links_trust_pages_on_main_pages(): void
    {
        foreach (['/', '/berita', '/game', '/bed-time-stories', '/tentang'] as $path) {
            $r = $this->get(self::HOST.$path)->assertOk();
            foreach (['/kebijakan-privasi', '/syarat-ketentuan', '/tentang', '/redaksi', '/kontak'] as $link) {
                $r->assertSee('href="'.$link.'"', false);
            }
        }
    }

    public function test_sitemap_lists_trust_pages(): void
    {
        $xml = $this->get(self::HOST.'/sitemap.xml')->assertOk()->getContent();
        foreach (['/kebijakan-privasi', '/syarat-ketentuan', '/tentang', '/redaksi', '/kontak'] as $path) {
            $this->assertStringContainsString('<loc>https://jadidaring.test'.$path.'</loc>', $xml);
        }
    }

    public function test_ads_txt_is_404_until_a_real_publisher_id_is_configured(): void
    {
        config(['services.adsense.pub_id' => null]);
        $this->get(self::HOST.'/ads.txt')->assertNotFound();

        config(['services.adsense.pub_id' => 'ca-pub-XXXXXXXX']);
        $this->get(self::HOST.'/ads.txt')->assertNotFound();

        config(['services.adsense.pub_id' => self::PUB]);
        $r = $this->get(self::HOST.'/ads.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', (string) $r->headers->get('Content-Type'));
        $this->assertSame("google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0\n", $r->getContent());
    }

    public function test_nothing_renders_without_a_publisher_id_even_with_the_toggle_on(): void
    {
        config(['services.adsense.pub_id' => null]);
        AdSense::setAdsOn(true);
        $this->get(self::HOST.'/')->assertOk()
            ->assertDontSee('google-adsense-account', false)
            ->assertDontSee('adsbygoogle', false);
    }

    public function test_with_id_and_default_toggle_off_verification_is_live_but_no_ads(): void
    {
        config(['services.adsense.pub_id' => self::PUB]);
        $this->assertFalse(AdSense::adsOn());

        $this->get(self::HOST.'/ads.txt')->assertOk();
        foreach (['/', '/berita', '/kebijakan-privasi'] as $path) {
            $this->get(self::HOST.$path)->assertOk()
                ->assertSee('<meta name="google-adsense-account" content="'.self::PUB.'">', false)
                ->assertDontSee('adsbygoogle', false)
                ->assertDontSee('cookie iklan Google', false);
        }
    }

    public function test_with_toggle_on_the_ad_script_renders_on_public_reading_pages(): void
    {
        config(['services.adsense.pub_id' => self::PUB]);
        AdSense::setAdsOn(true);

        foreach (['/', '/berita', '/kebijakan-privasi'] as $path) {
            $this->get(self::HOST.$path)->assertOk()
                ->assertSee('<meta name="google-adsense-account" content="'.self::PUB.'">', false)
                ->assertSee('https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client='.self::PUB, false);
        }
    }

    public function test_admin_can_toggle_ads_on_and_off(): void
    {
        config(['services.adsense.pub_id' => self::PUB]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(self::HOST.'/admin/iklan')->assertOk()
            ->assertSee('Tampilkan iklan Google AdSense')
            ->assertSee('Verifikasi <code>ads.txt</code> dan meta tag tetap aktif', false)
            ->assertDontSee('adsbygoogle', false);

        $this->from(self::HOST.'/admin/iklan')->put(self::HOST.'/admin/iklan', ['ads_enabled' => '1'])->assertRedirect(self::HOST.'/admin/iklan');
        $this->assertTrue(AdSense::adsOn());
        $this->assertDatabaseHas('settings', ['key' => 'adsense_enabled', 'value' => '1']);

        $this->from(self::HOST.'/admin/iklan')->put(self::HOST.'/admin/iklan', [])->assertRedirect(self::HOST.'/admin/iklan');
        $this->assertFalse(AdSense::adsOn());
    }

    public function test_members_cannot_toggle_ads(): void
    {
        $member = User::factory()->member()->create(['username' => 'budi_99']);
        $this->actingAs($member)->put(self::HOST.'/admin/iklan', ['ads_enabled' => '1'])->assertForbidden();
        $this->assertFalse(AdSense::adsOn());
    }

    public function test_adsense_never_renders_on_account_login_admin_or_game_pages(): void
    {
        config(['services.adsense.pub_id' => self::PUB]);
        AdSense::setAdsOn(true);

        $this->get(self::HOST.'/masuk')->assertOk()->assertDontSee('adsbygoogle', false);
        $this->get(self::HOST.'/daftar')->assertOk()->assertDontSee('adsbygoogle', false);

        config(['singlepage.git_games' => 'drawquarium', 'singlepage.members_only_games' => '']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium']);
        $this->get(self::HOST.'/game/drawquarium')->assertOk()->assertDontSee('adsbygoogle', false);

        $member = User::factory()->member()->create(['username' => 'budi_99']);
        $this->actingAs($member)->get(self::HOST.'/akun')->assertOk()->assertDontSee('adsbygoogle', false)->assertDontSee('google-adsense-account', false);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(self::HOST.'/admin')->assertDontSee('adsbygoogle', false);
    }

    public function test_robots_txt_does_not_block_adsense_crawlers(): void
    {
        $robots = $this->get(self::HOST.'/robots.txt')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/User-agent: Mediapartners-Google\nUser-agent: AdsBot-Google\nUser-agent: AdsBot-Google-Mobile\nAllow: \/\n/', $robots);

        // The AdSense group (and the * group) never disallow the content sections.
        foreach (explode("\n\n", $robots) as $group) {
            foreach (['/berita', '/game', '/bed-time-stories', '/'] as $section) {
                $this->assertDoesNotMatchRegularExpression('#^Disallow: '.preg_quote($section, '#').'$#m', $group);
            }
        }
    }
}
