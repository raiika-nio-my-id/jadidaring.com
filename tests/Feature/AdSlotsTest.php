<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Article;
use App\Models\BedtimeStory;
use App\Models\CompanyProfile;
use App\Models\User;
use App\Support\AdSense;
use App\Support\NewsBody;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Manual AdSense slots: invisible unless pub id + /admin/iklan toggle + that slot's ad unit id; fixed reader-friendly positions only. */
class AdSlotsTest extends TestCase
{
    use RefreshDatabase;

    private const HOST = 'http://jadidaring.test';

    private const PUB = 'ca-pub-1234567890123456';

    private const IDS = [
        'article_after_body' => '1111111111',
        'article_mid' => '2222222222',
        'news_list_infeed' => '3333333333',
        'bedtime_after_story' => '4444444444',
        'game_catalog_infeed' => '5555555555',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['services.adsense.pub_id' => self::PUB]);
    }

    private function allOn(): void
    {
        AdSense::setAdsOn(true);
        AdSense::setSlotIds(self::IDS);
    }

    private function article(int $paragraphs, string $slug = 'artikel-panjang'): Article
    {
        $body = "Poin penting\n- Hal pertama\n- Hal kedua";
        for ($i = 1; $i <= $paragraphs; $i++) {
            $body .= "\n\nParagraf nomor {$i} berisi kalimat berita.";
        }

        return Article::query()->create([
            'topic' => 'teknologi', 'slug' => $slug, 'title' => 'Judul artikel uji iklan manual',
            'summary' => 'Ringkasan artikel uji iklan manual yang cukup panjang.', 'body' => $body,
            'sources' => [['url' => 'https://a.example/1', 'title' => 'A', 'domain' => 'a.example'], ['url' => 'https://b.example/1', 'title' => 'B', 'domain' => 'b.example']],
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    private function seedArticles(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            $this->article(2, 'artikel-nomor-'.$i);
        }
    }

    private function seedGames(int $n): void
    {
        for ($i = 1; $i <= $n; $i++) {
            CompanyProfile::factory()->game()->published()->create(['subdomain' => sprintf('gim%02d', $i), 'html' => '<html><head><title>Gim '.$i.'</title></head></html>']);
        }
    }

    private function adCount(string $html, string $slot): int
    {
        return substr_count($html, 'data-ad-pos="'.$slot.'"');
    }

    public function test_slot_ids_are_empty_by_default_and_nothing_renders(): void
    {
        AdSense::setAdsOn(true);
        $this->assertSame(array_fill_keys(array_keys(AdSense::SLOTS), ''), AdSense::slotIds());

        $a = $this->article(10);
        $this->seedArticles(7);
        $this->seedGames(9);
        foreach (['/berita', '/berita/teknologi', '/berita/teknologi/'.$a->slug, '/game'] as $path) {
            $this->get(self::HOST.$path)->assertOk()->assertDontSee('data-ad-pos', false)->assertDontSee('data-ad-slot', false);
        }
    }

    public function test_nothing_renders_when_toggle_is_off_even_with_ids(): void
    {
        AdSense::setSlotIds(self::IDS);
        $a = $this->article(10);
        $this->seedArticles(7);
        $this->seedGames(9);
        $story = BedtimeStory::factory()->published()->create();

        foreach (['/', '/berita', '/berita/teknologi', '/berita/teknologi/'.$a->slug, '/game', $story->url()] as $path) {
            $this->get(self::HOST.parse_url($path, PHP_URL_PATH))->assertOk()
                ->assertDontSee('adsbygoogle', false)->assertDontSee('data-ad-pos', false);
        }
    }

    public function test_nothing_renders_without_a_publisher_id(): void
    {
        config(['services.adsense.pub_id' => null]);
        $this->allOn();
        $a = $this->article(10);
        $this->get(self::HOST.'/berita/teknologi/'.$a->slug)->assertOk()->assertDontSee('data-ad-pos', false)->assertDontSee('adsbygoogle', false);
    }

    public function test_long_article_gets_mid_and_after_body_slots_in_the_right_places(): void
    {
        $this->allOn();
        $a = $this->article(10);
        $html = $this->get(self::HOST.'/berita/teknologi/'.$a->slug)->assertOk()->getContent();

        $this->assertSame(1, $this->adCount($html, 'article_mid'));
        $this->assertSame(1, $this->adCount($html, 'article_after_body'));
        $this->assertStringContainsString('<ins class="adsbygoogle jd-ad__unit" style="display:block" data-ad-client="'.self::PUB.'" data-ad-slot="2222222222" data-ad-format="auto" data-full-width-responsive="true"></ins>', $html);
        $this->assertStringContainsString('data-ad-slot="1111111111"', $html);
        $this->assertStringContainsString('<span class="jd-ad__label">Iklan</span>', $html);

        $pos = fn (string $needle): int => (int) strpos($html, $needle);
        // Mid slot: after paragraph 5, before paragraph 6, after the headline, lead and Poin penting.
        $this->assertGreaterThan($pos('Paragraf nomor 5 '), $pos('data-ad-pos="article_mid"'));
        $this->assertLessThan($pos('Paragraf nomor 6 '), $pos('data-ad-pos="article_mid"'));
        $this->assertGreaterThan($pos('class="news-keypoints"'), $pos('data-ad-pos="article_mid"'));
        $this->assertGreaterThan($pos('class="news-lead"'), $pos('data-ad-pos="article_mid"'));
        $this->assertGreaterThan($pos('<h1'), $pos('data-ad-pos="article_mid"'));
        // After body: after the share row, before Sumber and Komentar.
        $after = $pos('data-ad-pos="article_after_body"');
        $this->assertGreaterThan($pos('Paragraf nomor 10 '), $after);
        $this->assertGreaterThan($pos('class="news-share') ?: $pos('data-share'), $after);
        $this->assertLessThan($pos('id="sumber-h"'), $after);
        $this->assertLessThan($pos('id="komentar"'), $after);
    }

    public function test_short_article_has_no_mid_slot(): void
    {
        $this->allOn();
        $a = $this->article(7);
        $html = $this->get(self::HOST.'/berita/teknologi/'.$a->slug)->assertOk()->getContent();
        $this->assertSame(0, $this->adCount($html, 'article_mid'));
        $this->assertSame(1, $this->adCount($html, 'article_after_body'));
    }

    public function test_each_slot_is_independent(): void
    {
        AdSense::setAdsOn(true);
        AdSense::setSlotIds(['article_after_body' => '1111111111']);
        $a = $this->article(10);
        $html = $this->get(self::HOST.'/berita/teknologi/'.$a->slug)->assertOk()->getContent();
        $this->assertSame(1, $this->adCount($html, 'article_after_body'));
        $this->assertSame(0, $this->adCount($html, 'article_mid'));
    }

    public function test_news_list_and_topic_get_at_most_two_infeed_slots_after_card_6_and_12(): void
    {
        $this->allOn();
        $this->seedArticles(30);

        foreach (['/berita', '/berita/teknologi'] as $path) {
            $html = $this->get(self::HOST.$path)->assertOk()->getContent();
            $this->assertSame(2, $this->adCount($html, 'news_list_infeed'), $path);
            $this->assertStringContainsString('class="jd-ad jd-ad--grid"', $html);
            $cards = explode('class="news-card', $html);
            // 6 cards before the first slot.
            $this->assertSame(6, substr_count(explode('data-ad-pos="news_list_infeed"', $html)[0], 'class="news-card'));
            $this->assertCount(13, $cards);
        }

        // Infinite-scroll batches and the home page never carry slots.
        $this->get(self::HOST.'/berita?page=2&partial=1')->assertOk()->assertDontSee('data-ad-pos', false);
        $this->get(self::HOST.'/')->assertOk()->assertDontSee('data-ad-pos', false);
    }

    public function test_short_news_list_has_no_trailing_slot(): void
    {
        $this->allOn();
        $this->seedArticles(6);
        $this->get(self::HOST.'/berita')->assertOk()->assertDontSee('data-ad-pos', false);
    }

    public function test_bedtime_story_slot_after_moral_and_share(): void
    {
        $this->allOn();
        $story = BedtimeStory::factory()->published()->create(['moral' => 'Kejujuran selalu menang.']);
        $html = $this->get(self::HOST.parse_url($story->url(), PHP_URL_PATH))->assertOk()->getContent();

        $this->assertSame(1, $this->adCount($html, 'bedtime_after_story'));
        $this->assertStringContainsString('data-ad-slot="4444444444"', $html);
        $this->assertGreaterThan(strpos($html, 'class="bedtime-moral"'), strpos($html, 'data-ad-pos="bedtime_after_story"'));
        $this->assertGreaterThan(strpos($html, 'class="bedtime-body'), strpos($html, 'data-ad-pos="bedtime_after_story"'));
    }

    public function test_game_catalog_slot_after_six_cards_but_never_on_play_pages(): void
    {
        $this->allOn();
        $this->seedGames(12);

        $html = $this->get(self::HOST.'/game?sort=az')->assertOk()->getContent();
        $this->assertSame(1, $this->adCount($html, 'game_catalog_infeed'));
        $this->assertSame(6, substr_count(explode('data-ad-pos="game_catalog_infeed"', $html)[0], '<a href="/game/gim'));
        $this->get(self::HOST.'/game?sort=az&page=2&partial=1')->assertOk()->assertDontSee('data-ad-pos', false);

        config(['singlepage.git_games' => 'drawquarium', 'singlepage.members_only_games' => '']);
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium']);
        $this->get(self::HOST.'/game/drawquarium')->assertOk()->assertDontSee('data-ad-pos', false)->assertDontSee('adsbygoogle', false);
    }

    public function test_slots_never_render_on_excluded_paths(): void
    {
        $this->allOn();
        foreach (['/admin', '/akun', '/masuk', '/game/gim01', '/game/gim01/embed'] as $path) {
            $this->assertSame('', AdSense::slotFor('article_after_body', Request::create(self::HOST.$path)), $path);
        }
        $this->assertSame('', AdSense::slotFor('article_after_body', Request::create(self::HOST.'/berita'), true), 'noindex');
        $this->assertSame('1111111111', AdSense::slotFor('article_after_body', Request::create(self::HOST.'/berita')));

        $this->get(self::HOST.'/masuk')->assertOk()->assertDontSee('data-ad-pos', false);
        $member = User::factory()->member()->create(['username' => 'budi_99']);
        $this->actingAs($member)->get(self::HOST.'/akun')->assertOk()->assertDontSee('data-ad-pos', false);
    }

    public function test_split_for_ad_keeps_short_bodies_whole_and_never_splits_blocks(): void
    {
        $short = ["Poin penting\n- a\n- b", 'p1', 'p2', 'p3'];
        $this->assertSame([NewsBody::render($short), ''], NewsBody::splitForAd($short));

        $long = ["Poin penting\n- a\n- b", 'p1', 'p2', '## Sub', 'p3', 'p4', 'p5', 'p6', 'p7', 'p8'];
        [$before, $after] = NewsBody::splitForAd($long);
        $this->assertSame(NewsBody::render($long), $before.$after);
        $this->assertStringEndsWith('<p>p5</p>', $before);
        $this->assertStringStartsWith('<p>p6</p>', $after);
        $this->assertStringContainsString('</aside>', $before);
    }

    public function test_admin_saves_validates_and_audits_slot_ids(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(self::HOST.'/admin/iklan')->assertOk()
            ->assertSee('Posisi iklan manual')
            ->assertSee('name="slots[article_after_body]"', false)
            ->assertSee('name="slots[game_catalog_infeed]"', false)
            ->assertSee('setelah isi artikel dan tombol Bagikan', false)
            ->assertDontSee('data-ad-pos', false);

        $this->from(self::HOST.'/admin/iklan')->put(self::HOST.'/admin/iklan', ['slots' => ['article_after_body' => '12345678', 'news_list_infeed' => '']])
            ->assertRedirect(self::HOST.'/admin/iklan')->assertSessionHasNoErrors();
        $this->assertSame('12345678', AdSense::slotIds()['article_after_body']);
        $this->assertSame('', AdSense::slotIds()['news_list_infeed']);
        $this->assertFalse(AdSense::adsOn());
        $this->assertDatabaseHas('settings', ['key' => 'adsense_slot_article_after_body', 'value' => '12345678']);
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'adsense.slot')->count());

        foreach (['1234567', '123456789012345678901', 'ca-pub-1234567890', '12345678a', '<script>'] as $bad) {
            $this->from(self::HOST.'/admin/iklan')->put(self::HOST.'/admin/iklan', ['slots' => ['article_mid' => $bad]])
                ->assertRedirect(self::HOST.'/admin/iklan')->assertSessionHasErrors('slots.article_mid');
        }
        $this->assertSame('', AdSense::slotIds()['article_mid']);

        $this->from(self::HOST.'/admin/iklan')->put(self::HOST.'/admin/iklan', ['ads_enabled' => '1', 'slots' => ['article_after_body' => '12345678']])->assertSessionHasNoErrors();
        $this->assertTrue(AdSense::adsOn());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'adsense.slot')->count(), 'unchanged ids are not re-audited');
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'adsense.toggle')->count());
    }

    public function test_members_cannot_set_slot_ids(): void
    {
        $member = User::factory()->member()->create(['username' => 'budi_99']);
        $this->actingAs($member)->put(self::HOST.'/admin/iklan', ['slots' => ['article_mid' => '12345678']])->assertForbidden();
        $this->assertSame('', AdSense::slotIds()['article_mid']);
    }
}
