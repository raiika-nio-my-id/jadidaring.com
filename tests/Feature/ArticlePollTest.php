<?php

namespace Tests\Feature;

use App\Models\AdminAuditLog;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ArticlePollVote;
use App\Models\ArticleSocialPost;
use App\Models\User;
use App\Services\ArticlePoll;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Discussion question + one-vote-per-device poll (vote can be moved), and sourced comments mixed into Komentar. */
class ArticlePollTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const DEV = 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['singlepage.members_only_games' => '', 'singlepage.git_games' => '']);
        ArticlePoll::setEnabled(true);
    }

    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    private function article(array $over = []): Article
    {
        return Article::query()->create($over + [
            'topic' => 'ekonomi', 'slug' => 'harga-beras-uji', 'title' => 'Harga beras naik di sejumlah daerah minggu ini',
            'summary' => 'Ringkasan artikel ekonomi yang cukup panjang untuk uji poll diskusi.',
            'body' => "Paragraf pertama yang cukup panjang untuk dibaca.\n\nParagraf kedua.",
            'sources' => [['url' => 'https://contoh.example/a', 'title' => 'A', 'domain' => 'contoh.example'], ['url' => 'https://lain.example/b', 'title' => 'B', 'domain' => 'lain.example']],
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    public function test_article_page_has_fallback_question_and_hides_netizen_block_when_empty(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();

        $this->assertStringContainsString('Kamu setuju harga segini?', $html);
        $this->assertStringContainsString('data-poll', $html);
        $this->assertStringContainsString('Tulis komentar', $html);
        $this->assertStringContainsString('data-opt="2"', $html);
        $this->assertStringNotContainsString('Kata netizen', $html);
        $this->assertStringNotContainsString('Bukan komentar pembaca Jadidaring', $html);
        $this->assertStringNotContainsString('platform.twitter.com', $html);
        $this->assertStringContainsString('id="tulis-komentar"', $html);
        $this->assertLessThan(strpos($html, 'news-comments__list'), strpos($html, 'id="tulis-komentar"'));
        $this->assertStringNotContainsString('class="news-comment news-comment--sourced"', $html);
        $pollCard = 'class="clay-card clay-card--lavender news-poll-card"';
        $commentCard = 'class="clay-card clay-card--lavender news-comments" id="komentar"';
        $this->assertNotFalse(strpos($html, $pollCard));
        $this->assertNotFalse(strpos($html, $commentCard));
        $this->assertLessThan(strpos($html, $commentCard), strpos($html, $pollCard));
        $commentStart = strpos($html, $commentCard);
        $commentHtml = substr($html, $commentStart, strpos($html, '</section>', $commentStart) - $commentStart);
        $this->assertStringNotContainsString('data-poll', $commentHtml);
        $this->assertStringNotContainsString('news-poll__opt', $commentHtml);
        $this->assertStringContainsString('>Komentar</h2>', $commentHtml);
        $this->assertStringNotContainsString('news-comments__sub', $commentHtml);
    }

    public function test_topic_fallback_without_price_keyword(): void
    {
        $a = $this->article(['topic' => 'musibah', 'slug' => 'banjir-uji', 'title' => 'Banjir besar merendam ratusan rumah di kota']);
        $this->get(self::SITE.$a->url())->assertSee('Apa yang kamu rasakan membaca ini?');
    }

    public function test_custom_question_wins(): void
    {
        $a = $this->article(['poll_question' => 'Apakah kamu mau coba sendiri?', 'poll_options' => ['Mau', 'Nanti dulu']]);
        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertStringContainsString('Apakah kamu mau coba sendiri?', $html);
        $this->assertStringNotContainsString('data-opt="2"', $html);
    }

    public function test_change_vote_updates_and_never_double_counts(): void
    {
        $a = $this->article();
        $url = self::SITE.'/api/poll/'.$a->id;

        $this->postJson($url.'/vote', ['option' => 1, 'v' => self::DEV])->assertOk()->assertJson(['mine' => 1, 'total' => 1, 'counts' => [0, 1, 0]]);
        // same device, different option: the row moves, counts stay at one vote
        $this->postJson($url.'/vote', ['option' => 0, 'v' => self::DEV])->assertOk()->assertJson(['mine' => 0, 'total' => 1, 'counts' => [1, 0, 0]]);
        $this->assertSame(1, ArticlePollVote::query()->count());
        // same choice again: kept, still one row
        $this->postJson($url.'/vote', ['option' => 0, 'v' => self::DEV])->assertOk()->assertJson(['mine' => 0, 'total' => 1, 'counts' => [1, 0, 0]]);
        $this->assertSame(1, ArticlePollVote::query()->count());

        $this->postJson($url.'/vote', ['option' => 1, 'v' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb'])->assertOk()->assertJson(['total' => 2, 'counts' => [1, 1, 0]]);
        // first device moves again while a second vote is present
        $this->postJson($url.'/vote', ['option' => 2, 'v' => self::DEV])->assertOk()->assertJson(['mine' => 2, 'total' => 2, 'counts' => [0, 1, 1]]);
        $this->assertSame(2, ArticlePollVote::query()->count());

        $this->getJson($url.'?v='.self::DEV)->assertOk()->assertJson(['mine' => 2, 'total' => 2])->assertHeader('Cache-Control', 'no-store, private');
        $this->getJson($url)->assertOk()->assertJson(['mine' => null, 'total' => 2]);
        // raw device id is never stored
        $this->assertSame(0, ArticlePollVote::query()->where('voter_hash', self::DEV)->count());
    }

    public function test_vote_validation_and_hidden_articles(): void
    {
        $a = $this->article();
        $this->postJson(self::SITE.'/api/poll/'.$a->id.'/vote', ['option' => 5, 'v' => self::DEV])->assertStatus(422);
        $this->postJson(self::SITE.'/api/poll/'.$a->id.'/vote', ['option' => 1, 'v' => 'not hex'])->assertStatus(422);
        $h = $this->article(['slug' => 'draf-uji', 'status' => 'draft']);
        $this->postJson(self::SITE.'/api/poll/'.$h->id.'/vote', ['option' => 1, 'v' => self::DEV])->assertNotFound();
        $this->getJson(self::SITE.'/api/poll/'.$h->id)->assertNotFound();
    }

    public function test_ip_cap_per_article(): void
    {
        $a = $this->article();
        $ip = ArticlePoll::ipHash('127.0.0.1');

        for ($i = 0; $i < 30; $i++) {
            ArticlePollVote::query()->create(['article_id' => $a->id, 'option' => 0, 'voter_hash' => hash('sha256', 'x'.$i), 'ip_hash' => $ip]);
        }

        $this->postJson(self::SITE.'/api/poll/'.$a->id.'/vote', ['option' => 1, 'v' => self::DEV])->assertStatus(429);
    }

    public function test_admin_api_sets_poll_fields_and_reset(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id;

        $this->patchJson($api, ['poll_question' => 'Apakah harga ini wajar?', 'poll_options' => ['Wajar', 'Mahal']], $this->key())
            ->assertOk()->assertJsonPath('article.poll.q', 'Apakah harga ini wajar?')->assertJsonPath('article.poll.custom', true);
        $this->patchJson($api, ['poll_question' => 'Hanya pertanyaan tanpa pilihan'], $this->key())->assertStatus(422);
        $this->patchJson($api, ['poll_question' => null, 'poll_options' => null], $this->key())->assertOk()->assertJsonPath('article.poll.custom', false);
        $this->patchJson($api, ['poll_question' => 'Apakah harga ini wajar?', 'poll_options' => ['A']], $this->key())->assertStatus(422);
    }

    public function test_social_posts_api_sets_renders_native_cards_and_clears(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id.'/social-posts';

        $this->postJson($api, ['urls' => []])->assertStatus(401);
        $this->postJson($api, ['urls' => ['https://x.com/budi_santoso/status/1234567890123', 'https://twitter.com/ani/status/9999999999?s=20', 'https://evil.example/ani/status/123456', 'https://x.com/budi_santoso/status/1234567890123']], $this->key())
            ->assertOk()->assertJsonCount(2, 'social_posts')->assertJsonPath('skipped.0', 'https://evil.example/ani/status/123456')
            ->assertJsonPath('social_posts.1.url', 'https://x.com/ani/status/9999999999');

        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertStringNotContainsString('Kata netizen', $html);
        $this->assertStringNotContainsString('Bukan komentar pembaca Jadidaring', $html);
        $this->assertStringContainsString('dari X', $html);
        $this->assertStringContainsString('lihat asli', $html);
        $this->assertStringContainsString('https://x.com/budi_santoso/status/1234567890123', $html);
        $this->assertStringContainsString('class="news-comment news-comment--sourced"', $html);
        $this->assertStringContainsString('id="tulis-komentar"', $html);
        $this->assertLessThan(strpos($html, 'news-comments__list'), strpos($html, 'id="tulis-komentar"'));
        $listStart = strpos($html, 'news-comments__list');
        $this->assertNotFalse($listStart);
        $this->assertGreaterThan($listStart, strpos($html, 'news-comment--sourced', $listStart));
        $this->assertStringNotContainsString('news-netizen__post', $html);
        $this->assertStringNotContainsString('twitter-tweet', $html);
        $this->assertStringNotContainsString('platform.twitter.com', $html);
        $this->assertStringNotContainsString('widgets.js', $html);

        $this->getJson(self::SITE.$a->url().'/komentar')->assertOk()
            ->assertJsonCount(2, 'comments')
            ->assertJsonPath('comments.0.source.label', 'X')
            ->assertJsonPath('comments.0.source.platform', 'x');

        $this->getJson($api, $this->key())->assertOk()->assertJsonCount(2, 'social_posts');

        $this->postJson($api, ['urls' => []], $this->key())->assertOk()->assertJsonCount(0, 'social_posts');
        $this->assertSame(0, ArticleSocialPost::query()->count());
        $this->assertStringNotContainsString('Kata netizen', $this->get(self::SITE.$a->url())->getContent());
    }

    public function test_social_posts_payload_stores_excerpt_and_panel_keeps_it(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id.'/social-posts';

        $this->postJson($api, ['posts' => [[
            'url' => 'https://x.com/sari_w/status/11111111111',
            'name' => 'Sari Wibowo',
            'text' => "Tarifnya naik tapi golongan gratis nambah. Menurutku masih oke.\nhttps://t.co/abcdefg",
            'posted_at' => '2026-12-03T07:04:53Z',
        ]]], $this->key())->assertOk()
            ->assertJsonPath('social_posts.0.name', 'Sari Wibowo')
            ->assertJsonPath('social_posts.0.platform', 'x')
            ->assertJsonPath('social_posts.0.platform_label', 'X')
            ->assertJsonPath('social_posts.0.initials', 'SW')
            ->assertJsonPath('social_posts.0.handle', 'sari_w');

        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertStringContainsString('Sari Wibowo', $html);
        $this->assertStringContainsString('Tarifnya naik tapi golongan gratis nambah. Menurutku masih oke.', $html);
        $this->assertStringNotContainsString('t.co/abcdefg', $html);
        $this->assertStringContainsString('dari X', $html);
        $this->assertStringContainsString('lihat asli', $html);
        $this->assertStringContainsString('class="news-comment news-comment--sourced"', $html);
        $this->assertStringNotContainsString('Kata netizen', $html);
        $this->assertSame('3 Des 2026', ArticlePoll::socialPosts($a->id)[0]['posted']);
        $this->assertSame('2026-12-03T07:04:53+00:00', ArticlePoll::socialPosts($a->id)[0]['at']);

        // The /admin form only pastes URLs: the stored excerpt must survive a URL-only rewrite of the same post.
        $this->postJson($api, ['urls' => ['https://x.com/sari_w/status/11111111111']], $this->key())
            ->assertOk()->assertJsonPath('social_posts.0.name', 'Sari Wibowo')
            ->assertJsonPath('social_posts.0.excerpt', 'Tarifnya naik tapi golongan gratis nambah. Menurutku masih oke.');
    }

    public function test_admin_can_remove_one_device_vote_or_reset_all(): void
    {
        $a = $this->article();
        $url = self::SITE.'/api/poll/'.$a->id.'/vote';
        $this->postJson($url, ['option' => 1, 'v' => self::DEV])->assertOk();
        $this->postJson($url, ['option' => 0, 'v' => 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb'])->assertOk();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id.'/poll-votes';

        $this->deleteJson($api, [], [])->assertStatus(401);
        $this->deleteJson($api.'?v='.self::DEV, [], $this->key())->assertOk()->assertJson(['deleted' => 1]);
        $this->assertSame(1, ArticlePollVote::query()->count());
        $this->deleteJson($api, [], $this->key())->assertOk()->assertJson(['deleted' => 1]);
        $this->assertSame(0, ArticlePollVote::query()->count());
    }

    public function test_social_posts_accept_other_platforms_and_label_the_source(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id.'/social-posts';

        $this->postJson($api, ['posts' => [[
            'url' => 'https://www.youtube.com/watch?v=dQw4w9wgGcQ&lc=UgxCommentId',
            'name' => 'Rina',
            'text' => 'Setuju, tarifnya memang terasa mahal.',
        ]]], $this->key())->assertOk()
            ->assertJsonPath('social_posts.0.platform', 'youtube')
            ->assertJsonPath('social_posts.0.platform_label', 'YouTube')
            ->assertJsonPath('social_posts.0.url', 'https://www.youtube.com/watch?v=dQw4w9wgGcQ&lc=UgxCommentId');

        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertStringContainsString('dari YouTube', $html);
        $this->assertStringContainsString('lihat asli', $html);
        $this->assertStringNotContainsString('Kata netizen', $html);
        $this->assertStringContainsString('class="news-comment news-comment--sourced"', $html);
        $this->assertStringContainsString('Setuju, tarifnya memang terasa mahal.', $html);
        $this->assertStringNotContainsString('twitter-tweet', $html);
    }

    public function test_sourced_and_local_comments_share_one_list_sorted_by_date(): void
    {
        $a = $this->article();
        $user = User::factory()->member()->create(['username' => 'rani']);
        $local = ArticleComment::query()->create([
            'article_id' => $a->id,
            'user_id' => $user->id,
            'body' => 'Komentar lokal lebih lama',
        ]);
        $local->forceFill([
            'created_at' => '2026-12-01T10:00:00Z',
            'updated_at' => '2026-12-01T10:00:00Z',
        ])->save();
        $this->postJson(self::SITE.'/api/admin/news/articles/'.$a->id.'/social-posts', ['posts' => [[
            'url' => 'https://x.com/sari_w/status/11111111111',
            'name' => 'Sari Wibowo',
            'text' => 'Komentar dari X lebih baru',
            'posted_at' => '2026-12-03T07:04:53Z',
        ]]], $this->key())->assertOk();

        $this->getJson(self::SITE.$a->url().'/komentar')->assertOk()
            ->assertJsonCount(2, 'comments')
            ->assertJsonPath('comments.0.user', 'Sari Wibowo')
            ->assertJsonPath('comments.0.body', 'Komentar dari X lebih baru')
            ->assertJsonPath('comments.0.source.label', 'X')
            ->assertJsonPath('comments.0.source.url', 'https://x.com/sari_w/status/11111111111')
            ->assertJsonPath('comments.1.user', 'rani')
            ->assertJsonPath('comments.1.body', 'Komentar lokal lebih lama')
            ->assertJsonPath('comments.1.source', null);

        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertStringNotContainsString('Kata netizen', $html);
        $this->assertStringNotContainsString('Belum ada komentar.', $html);
        $this->assertStringContainsString('id="tulis-komentar"', $html);
        $this->assertLessThan(strpos($html, 'news-comments__list'), strpos($html, 'id="tulis-komentar"'));
        $this->assertGreaterThan(strpos($html, 'news-comments__list'), strpos($html, 'news-comment--sourced'));

        $htmlAuth = $this->actingAs($user)->get(self::SITE.$a->url())->getContent();
        $this->assertStringContainsString('placeholder="Tulis komentar…"', $htmlAuth);
        $this->assertLessThan(strpos($htmlAuth, 'news-comments__list'), strpos($htmlAuth, 'id="tulis-komentar"'));
        $this->assertStringContainsString('id="c-body"', $htmlAuth);
    }

    public function test_social_posts_max_three(): void
    {
        $a = $this->article();
        $urls = array_map(fn ($i) => 'https://x.com/u/status/10000000'.$i, range(1, 5));
        $this->postJson(self::SITE.'/api/admin/news/articles/'.$a->id.'/social-posts', ['urls' => $urls], $this->key())->assertOk()->assertJsonCount(3, 'social_posts');
    }

    public function test_panel_editor_saves_poll_and_posts(): void
    {
        $admin = \App\Models\User::factory()->admin()->create();
        $a = $this->article();
        $this->actingAs($admin)->put(self::SITE.'/admin/berita/'.$a->id, [
            'title' => $a->title, 'summary' => $a->summary, 'body' => str_repeat('Isi artikel. ', 30), 'topic' => 'ekonomi',
            'poll_question' => 'Setujukah kamu dengan ini?', 'poll_options_text' => "Ya\nTidak",
            'social_urls' => "https://x.com/foo/status/123456789\nngawur",
        ])->assertRedirect();
        $a->refresh();
        $this->assertSame(['Ya', 'Tidak'], $a->poll_options);
        $this->assertSame(1, ArticleSocialPost::query()->count());
    }

    public function test_poll_card_is_hidden_when_disabled(): void
    {
        ArticlePoll::setEnabled(false);
        $a = $this->article();
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();

        $this->assertStringNotContainsString('class="clay-card clay-card--lavender news-poll-card"', $html);
        $this->assertStringNotContainsString('data-poll', $html);
        $this->assertStringNotContainsString('data-poll-write', $html);
        $this->assertStringNotContainsString('id="diskusi"', $html);
        $this->assertStringNotContainsString('news-poll.js', $html);
        $this->assertStringNotContainsString('>Diskusi</h2>', $html);
        $this->assertStringContainsString('class="clay-card clay-card--lavender news-comments" id="komentar"', $html);
        $this->assertStringContainsString('>Komentar</h2>', $html);
        $this->assertStringContainsString('id="tulis-komentar"', $html);

        // Endpoints and stored data stay available while the card is hidden.
        $this->postJson(self::SITE.'/api/poll/'.$a->id.'/vote', ['option' => 0, 'v' => self::DEV])
            ->assertOk()->assertJsonPath('total', 1);
        $this->assertSame(1, ArticlePollVote::query()->count());
    }

    public function test_admin_can_toggle_the_poll_and_it_is_off_by_default(): void
    {
        ArticlePoll::setEnabled(false);
        $this->assertFalse(ArticlePoll::enabled());
        $this->assertDatabaseMissing('settings', ['key' => 'poll_enabled', 'value' => '1']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->get(self::SITE.'/admin/pengaturan')->assertOk()
            ->assertSee('Tampilkan polling pembaca di artikel');

        $this->from(self::SITE.'/admin/pengaturan')->put(self::SITE.'/admin/pengaturan', ['poll_enabled' => '1'])
            ->assertRedirect(self::SITE.'/admin/pengaturan');
        $this->assertTrue(ArticlePoll::enabled());
        $this->assertDatabaseHas('settings', ['key' => 'poll_enabled', 'value' => '1']);
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'poll.toggle')->where('target_label', 'on')->count());

        $a = $this->article();
        $this->get(self::SITE.$a->url())->assertOk()
            ->assertSee('class="clay-card clay-card--lavender news-poll-card"', false)
            ->assertSee('data-poll', false);

        $this->from(self::SITE.'/admin/pengaturan')->put(self::SITE.'/admin/pengaturan', [])
            ->assertRedirect(self::SITE.'/admin/pengaturan');
        $this->assertFalse(ArticlePoll::enabled());
        $this->assertSame(1, AdminAuditLog::query()->where('action', 'poll.toggle')->where('target_label', 'off')->count());
        $this->get(self::SITE.$a->url())->assertOk()
            ->assertDontSee('class="clay-card clay-card--lavender news-poll-card"', false)
            ->assertDontSee('data-poll', false)
            ->assertDontSee('news-poll.js', false);
    }

    public function test_members_cannot_toggle_the_poll(): void
    {
        ArticlePoll::setEnabled(false);
        $member = User::factory()->member()->create(['username' => 'budi_99']);
        $this->actingAs($member)->put(self::SITE.'/admin/pengaturan', ['poll_enabled' => '1'])->assertForbidden();
        $this->assertFalse(ArticlePoll::enabled());
    }
}
