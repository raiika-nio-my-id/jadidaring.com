<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ArticleRedirectTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://admin.jadidaring.test/api/admin/news';

    private const SITE = 'http://jadidaring.test';

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    private function article(string $slug, string $topic = 'politik', string $status = 'published'): Article
    {
        $a = new Article;
        $a->forceFill([
            'topic' => $topic, 'slug' => $slug, 'title' => 'Judul '.$slug.' cukup panjang',
            'summary' => 'Ringkasan artikel '.$slug.' yang cukup panjang.',
            'body' => str_repeat("Kalimat berita yang cukup panjang untuk lolos. ", 80),
            'sources' => [['title' => 'A', 'url' => 'https://a.example.com/1', 'domain' => 'a.example.com'], ['title' => 'B', 'url' => 'https://b.example.com/2', 'domain' => 'b.example.com']],
            'status' => $status, 'published_at' => now()->subHour(),
        ])->save();

        return $a->fresh();
    }

    public function test_requires_the_admin_key(): void
    {
        $a = $this->article('lama');
        $b = $this->article('baru');

        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $b->id])->assertUnauthorized();
        $this->deleteJson(self::API.'/articles/'.$a->id.'/redirect')->assertUnauthorized();
        $this->assertNull($a->fresh()->redirect_to_article_id);
    }

    public function test_redirect_hides_old_article_and_301s_across_topics(): void
    {
        $old = $this->article('kasus-lama', 'politik');
        $new = $this->article('kasus-berkembang', 'ekonomi');

        $this->get(self::SITE.$old->url())->assertOk();

        $res = $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())
            ->assertCreated()
            ->assertJsonPath('article.id', $old->id)
            ->assertJsonPath('article.status', 'hidden')
            ->assertJsonPath('article.redirect_to', $new->id)
            ->assertJsonPath('redirect.from.id', $old->id)
            ->assertJsonPath('redirect.to.id', $new->id)
            ->assertJsonPath('redirect.final.id', $new->id)
            ->assertJsonPath('redirect.status', 301)
            ->assertJsonPath('redirect.hidden_by_redirect', true);
        $this->assertStringEndsWith('/berita/ekonomi/kasus-berkembang', $res->json('redirect.to.url'));

        $old->refresh();
        $this->assertSame('hidden', $old->status);
        $this->assertSame($new->id, $old->redirect_to_article_id);

        // old URL (own topic, and a wrong topic in the URL) lands on the new article's real URL
        $this->get(self::SITE.'/berita/politik/kasus-lama')->assertStatus(301)->assertRedirect($new->url());
        $this->get(self::SITE.'/berita/gaming/kasus-lama')->assertStatus(301)->assertRedirect($new->url());
        $this->get(self::SITE.$new->url())->assertOk();
    }

    public function test_target_by_slug(): void
    {
        $old = $this->article('lama-slug');
        $new = $this->article('baru-slug', 'teknologi');

        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_slug' => 'baru-slug'], $this->key())->assertCreated()->assertJsonPath('redirect.to.id', $new->id);
        $this->get(self::SITE.$old->url())->assertStatus(301)->assertRedirect($new->url());
    }

    public function test_redirected_article_disappears_from_listings_feeds_and_sitemaps(): void
    {
        $old = $this->article('hilang-dari-daftar');
        $new = $this->article('tampil-di-daftar');
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        foreach (['/', '/berita', '/berita/politik'] as $path) {
            $this->get(self::SITE.$path)->assertOk()->assertDontSee('/berita/politik/hilang-dari-daftar');
        }

        $this->get(self::SITE.'/berita')->assertSee('tampil-di-daftar');

        foreach (['/sitemap.xml', '/news-sitemap.xml', '/feed', '/berita/rss.xml', '/llms.txt'] as $path) {
            $this->get(self::SITE.$path)->assertOk()->assertDontSee('hilang-dari-daftar')->assertSee('tampil-di-daftar');
        }
    }

    public function test_rejects_self_circular_and_not_live_targets(): void
    {
        $a = $this->article('a-satu');
        $b = $this->article('b-dua');
        $draft = $this->article('c-draf', 'politik', 'draft');
        $hidden = $this->article('d-tersembunyi', 'politik', 'hidden');
        $future = $this->article('e-terjadwal');
        $future->forceFill(['published_at' => now()->addDay()])->save();

        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $a->id], $this->key())
            ->assertStatus(422)->assertJsonPath('message', 'An article cannot redirect to itself.');
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $draft->id], $this->key())->assertStatus(422)->assertJsonFragment(['message' => "Target article #{$draft->id} is not live (status 'draft'). Only a published article can be a redirect destination."]);
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $hidden->id], $this->key())->assertStatus(422)->assertJsonPath('errors.target_id.0', fn ($m) => str_contains($m, "'hidden'"));
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $future->id], $this->key())->assertStatus(422);
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => 99999], $this->key())->assertNotFound();
        $this->postJson(self::API.'/articles/99999/redirect', ['target_id' => $b->id], $this->key())->assertNotFound();
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', [], $this->key())->assertStatus(422);
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $b->id, 'target_slug' => 'b-dua'], $this->key())->assertStatus(422);
        $this->assertNull($a->fresh()->redirect_to_article_id);
        $this->assertSame('published', $a->fresh()->status);

        // circular: B -> A is set, A -> B must fail, and so must a longer loop
        $this->postJson(self::API.'/articles/'.$b->id.'/redirect', ['target_id' => $a->id], $this->key())->assertCreated();
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $b->id], $this->key())
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Circular redirect'));

        $c = $this->article('f-tiga');
        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $c->id], $this->key())->assertCreated();
        $this->postJson(self::API.'/articles/'.$c->id.'/redirect', ['target_id' => $b->id], $this->key())
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Circular redirect'));
        $this->assertNull($c->fresh()->redirect_to_article_id);
    }

    public function test_a_redirected_target_is_rejected_with_a_hint(): void
    {
        $a = $this->article('x-satu');
        $b = $this->article('x-dua');
        $c = $this->article('x-tiga');
        $this->postJson(self::API.'/articles/'.$b->id.'/redirect', ['target_id' => $c->id], $this->key())->assertCreated();

        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $b->id], $this->key())
            ->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, "Use article #{$c->id}"));
    }

    public function test_chains_collapse_to_one_hop_and_follow_later_redirects(): void
    {
        $a = $this->article('rantai-a');
        $b = $this->article('rantai-b', 'ekonomi');
        $c = $this->article('rantai-c', 'teknologi');

        $this->postJson(self::API.'/articles/'.$a->id.'/redirect', ['target_id' => $b->id], $this->key())->assertCreated();
        $this->get(self::SITE.$a->url())->assertStatus(301)->assertRedirect($b->url());

        // B later redirected onward: A (and B) now end at C directly, no hop through B
        $res = $this->postJson(self::API.'/articles/'.$b->id.'/redirect', ['target_id' => $c->id], $this->key())->assertCreated();
        $res->assertJsonPath('redirect.final.id', $c->id);
        $this->get(self::SITE.$a->url())->assertStatus(301)->assertRedirect($c->url());
        $this->get(self::SITE.$b->url())->assertStatus(301)->assertRedirect($c->url());

        // undoing B -> C sends A back to B
        $this->deleteJson(self::API.'/articles/'.$b->id.'/redirect', [], $this->key())->assertOk();
        $this->get(self::SITE.$a->url())->assertStatus(301)->assertRedirect($b->url());
        $this->get(self::SITE.$b->url())->assertOk();
    }

    public function test_old_slug_redirects_follow_the_article_to_its_final_target(): void
    {
        $old = $this->article('lama-terpotong');
        $new = $this->article('versi-baru', 'ekonomi');
        DB::table('article_slug_redirects')->insert(['old_slug' => 'slug-lama-sekali', 'article_id' => $old->id]);

        // before: slug-fix redirect still works as before
        $this->get(self::SITE.'/berita/politik/slug-lama-sekali')->assertStatus(301)->assertRedirect($old->url());

        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        // one hop straight to the final article, not old-slug -> old article -> new article
        $this->get(self::SITE.'/berita/politik/slug-lama-sekali')->assertStatus(301)->assertRedirect($new->url());
        $this->get(self::SITE.$old->url())->assertStatus(301)->assertRedirect($new->url());

        $this->deleteJson(self::API.'/articles/'.$old->id.'/redirect', [], $this->key())->assertOk();
        $this->get(self::SITE.'/berita/politik/slug-lama-sekali')->assertStatus(301)->assertRedirect($old->url());
    }

    public function test_undo_restores_visibility_only_if_the_redirect_hid_it(): void
    {
        $old = $this->article('bisa-dibatalkan');
        $new = $this->article('pengganti');
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        $this->deleteJson(self::API.'/articles/'.$old->id.'/redirect')->assertUnauthorized();
        $this->deleteJson(self::API.'/articles/'.$old->id.'/redirect', [], $this->key())
            ->assertOk()->assertJsonPath('article.status', 'published')->assertJsonPath('article.redirect_to', null)->assertJsonPath('restored', true);
        $this->assertSame(0, DB::table('articles')->where('id', $old->id)->whereNotNull('redirect_to_article_id')->count());
        $this->get(self::SITE.$old->url())->assertOk();
        $this->get(self::SITE.'/berita')->assertSee('bisa-dibatalkan');

        // second undo: nothing to undo
        $this->deleteJson(self::API.'/articles/'.$old->id.'/redirect', [], $this->key())->assertNotFound();

        // an article that was already hidden stays hidden after undo
        $hidden = $this->article('sudah-hidden', 'politik', 'hidden');
        $this->postJson(self::API.'/articles/'.$hidden->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated()->assertJsonPath('redirect.hidden_by_redirect', false);
        $this->get(self::SITE.$hidden->url())->assertStatus(301)->assertRedirect($new->url());
        $this->deleteJson(self::API.'/articles/'.$hidden->id.'/redirect', [], $this->key())->assertOk()->assertJsonPath('article.status', 'hidden')->assertJsonPath('restored', false);
        $this->get(self::SITE.$hidden->url())->assertNotFound();
    }

    public function test_retargeting_keeps_the_hidden_by_redirect_flag(): void
    {
        $old = $this->article('retarget');
        $one = $this->article('tujuan-satu');
        $two = $this->article('tujuan-dua', 'gaming');

        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $one->id], $this->key())->assertCreated();
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $two->id], $this->key())->assertOk()->assertJsonPath('redirect.hidden_by_redirect', true);
        $this->get(self::SITE.$old->url())->assertStatus(301)->assertRedirect($two->url());

        $this->deleteJson(self::API.'/articles/'.$old->id.'/redirect', [], $this->key())->assertOk()->assertJsonPath('article.status', 'published');
    }

    public function test_redirected_article_cannot_be_republished_without_undoing(): void
    {
        $old = $this->article('tidak-bisa-terbit');
        $new = $this->article('terbit-baru');
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        $this->patchJson(self::API.'/articles/'.$old->id, ['status' => 'published'], $this->key())->assertStatus(422);
        $this->assertSame('hidden', $old->fresh()->status);
        $this->get(self::SITE.$old->url())->assertStatus(301);
    }

    public function test_dead_target_gives_404_not_a_loop(): void
    {
        $old = $this->article('target-akan-hilang');
        $new = $this->article('target-sementara');
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        $this->patchJson(self::API.'/articles/'.$new->id, ['status' => 'hidden'], $this->key())->assertOk();
        $this->get(self::SITE.$old->url())->assertNotFound();

        $this->patchJson(self::API.'/articles/'.$new->id, ['status' => 'published'], $this->key())->assertOk();
        $this->get(self::SITE.$old->url())->assertStatus(301)->assertRedirect($new->url());

        $this->deleteJson(self::API.'/articles/'.$new->id, [], $this->key())->assertOk();
        $this->get(self::SITE.$old->url())->assertNotFound();
        $this->assertNull($old->fresh()->redirect_to_article_id);
    }

    public function test_index_lists_redirect_to(): void
    {
        $old = $this->article('indeks-lama');
        $new = $this->article('indeks-baru');
        $this->postJson(self::API.'/articles/'.$old->id.'/redirect', ['target_id' => $new->id], $this->key())->assertCreated();

        $rows = collect($this->getJson(self::API.'/articles?status=hidden', $this->key())->assertOk()->json('articles'));
        $this->assertSame($new->id, $rows->firstWhere('id', $old->id)['redirect_to']);
    }
}
