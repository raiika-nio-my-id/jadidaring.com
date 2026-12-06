<?php

namespace Tests\Feature;

use App\Models\BedtimeStory;
use App\Models\User;
use App\Services\Admin\AdminBackup;
use App\Services\BedtimeCache;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class BedtimeStoriesIndonesianTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const BASE = 'https://jadidaring.test';

    private const API = 'http://jadidaring.test/api/admin/bedtime-stories';

    protected function tearDown(): void
    {
        File::deleteDirectory(AdminBackup::dir());
        File::deleteDirectory(storage_path('app/bedtime-img'));
        parent::tearDown();
    }

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    private function translateLion(): BedtimeStory
    {
        $story = BedtimeStory::query()->where('slug', 'the-lion-and-the-mouse')->firstOrFail();
        $story->update([
            'title_id' => 'Singa dan Tikus',
            'author_origin_id' => 'Yunani kuno',
            'body_id' => "Seekor singa besar sedang tidur di bawah pohon.\n\nSeekor tikus kecil tidak sengaja membangunkannya.",
            'moral_id' => 'Tidak ada kebaikan yang sia-sia, sekecil apa pun.',
        ]);

        return $story->fresh();
    }

    public function test_untranslated_story_has_no_switch_and_no_indonesian_page(): void
    {
        $res = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk();
        $res->assertDontSee('class="bt-lang"', false);
        $res->assertSee('<html lang="en">', false);
        $res->assertSee('<link rel="alternate" hreflang="en" href="'.self::BASE.'/bed-time-stories/the-lion-and-the-mouse">', false);
        $res->assertSee('<link rel="alternate" hreflang="x-default" href="'.self::BASE.'/bed-time-stories/the-lion-and-the-mouse">', false);
        $res->assertDontSee('hreflang="id"', false);

        $this->get(self::SITE.'/id/dongeng/singa-dan-tikus')->assertNotFound();
        $this->get(self::SITE.'/id/dongeng')->assertNotFound();
    }

    public function test_translation_gets_its_own_indonesian_page_with_switch_and_hreflang_pair(): void
    {
        $story = $this->translateLion();
        $this->assertSame('singa-dan-tikus', $story->slug_id);
        $this->assertTrue($story->hasTranslation());
        $this->assertSame('/id/dongeng/singa-dan-tikus', $story->urlId());

        $en = self::BASE.'/bed-time-stories/the-lion-and-the-mouse';
        $id = self::BASE.'/id/dongeng/singa-dan-tikus';

        $idRes = $this->get(self::SITE.'/id/dongeng/singa-dan-tikus')->assertOk();
        $idRes->assertSee('<html lang="id">', false);
        $idRes->assertSee('Singa dan Tikus');
        $idRes->assertSee('Seekor tikus kecil tidak sengaja membangunkannya.');
        $idRes->assertSee('Pesan moral');
        $idRes->assertSee('Tidak ada kebaikan yang sia-sia, sekecil apa pun.');
        $idRes->assertSee('<strong>Penulis:</strong> Aesop (Yunani kuno)', false);
        $idRes->assertSee('<link rel="canonical" href="'.$id.'">', false);
        $idRes->assertSee('class="bt-lang" data-current="id"', false);
        $idRes->assertSee('href="/bed-time-stories/the-lion-and-the-mouse" class="bt-lang__opt" hreflang="en"', false);
        $idRes->assertSee('<meta property="og:locale" content="id_ID">', false);
        $idRes->assertDontSee('noindex', false);

        $enRes = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk();
        $enRes->assertSee('<html lang="en">', false);
        $enRes->assertSee('class="bt-lang" data-current="en"', false);
        $enRes->assertSee('href="/id/dongeng/singa-dan-tikus" class="bt-lang__opt" hreflang="id"', false);
        $enRes->assertSee('<meta property="og:locale" content="en_US">', false);

        foreach ([$idRes, $enRes] as $res) {
            $res->assertSee('<link rel="alternate" hreflang="en" href="'.$en.'">', false);
            $res->assertSee('<link rel="alternate" hreflang="id" href="'.$id.'">', false);
            $res->assertSee('<link rel="alternate" hreflang="x-default" href="'.$en.'">', false);
        }

        // Draft stories hide both versions.
        $story->update(['status' => 'draft']);
        BedtimeCache::bump();
        $this->get(self::SITE.'/id/dongeng/singa-dan-tikus')->assertNotFound();
    }

    public function test_indonesian_listing_shows_only_translated_stories_and_pairs_with_english_listing(): void
    {
        $this->translateLion();

        $res = $this->get(self::SITE.'/id/dongeng')->assertOk();
        $res->assertSee('Dongeng Pengantar Tidur');
        $res->assertSee('Singa dan Tikus');
        $res->assertSee('/id/dongeng/singa-dan-tikus', false);
        $res->assertDontSee('The Ugly Duckling');
        $res->assertSee('<html lang="id">', false);
        $res->assertSee('class="bt-lang" data-current="id"', false);
        $res->assertSee('<link rel="alternate" hreflang="x-default" href="'.self::BASE.'/bed-time-stories">', false);

        $en = $this->get(self::SITE.'/bed-time-stories')->assertOk();
        $en->assertSee('class="bt-lang" data-current="en"', false);
        $en->assertSee('<link rel="alternate" hreflang="id" href="'.self::BASE.'/id/dongeng">', false);
    }

    public function test_sitemap_lists_both_language_versions(): void
    {
        $this->translateLion();

        $xml = $this->get(self::SITE.'/sitemap.xml')->assertOk()->getContent();
        $this->assertStringContainsString(self::BASE.'/bed-time-stories/the-lion-and-the-mouse', (string) $xml);
        $this->assertStringContainsString(self::BASE.'/id/dongeng/singa-dan-tikus', (string) $xml);
        $this->assertStringContainsString('<loc>'.self::BASE.'/id/dongeng</loc>', (string) $xml);
        $this->assertStringNotContainsString('/id/dongeng/itik', (string) $xml);
    }

    public function test_short_stories_are_never_noindexed_by_the_thin_news_rule(): void
    {
        $this->translateLion();
        $story = BedtimeStory::query()->where('slug', 'the-lion-and-the-mouse')->firstOrFail();
        $this->assertLessThan(300, str_word_count((string) $story->body_id));

        foreach (['/bed-time-stories/the-lion-and-the-mouse', '/id/dongeng/singa-dan-tikus', '/id/dongeng', '/bed-time-stories'] as $path) {
            $res = $this->get(self::SITE.$path)->assertOk();
            $res->assertDontSee('noindex', false);
            $this->assertNull($res->headers->get('X-Robots-Tag'), $path);
        }
    }

    public function test_api_accepts_both_languages_and_patches_translation_idempotently(): void
    {
        $payload = [
            'title' => 'The Wind in the Willows Night',
            'slug' => 'the-wind-night',
            'author' => 'Kenneth Grahame',
            'author_origin' => 'England, 1908',
            'body' => "Mole was tired of spring cleaning.\n\nHe went up into the sunshine.",
            'moral' => 'A little rest is good for everyone.',
            'title_id' => 'Malam Angin di Pohon Dedalu',
            'author_origin_id' => 'Inggris, 1908',
            'body_id' => "Mole sudah lelah bersih-bersih rumah.\n\nIa naik ke bawah sinar matahari.",
            'moral_id' => 'Sedikit istirahat baik untuk semua orang.',
        ];

        $created = $this->postJson(self::API, $payload, $this->key())->assertCreated();
        $created->assertJsonPath('story.slug_id', 'malam-angin-di-pohon-dedalu');
        $created->assertJsonPath('story.has_translation', true);
        $created->assertJsonPath('story.url_id', '/id/dongeng/malam-angin-di-pohon-dedalu');
        $created->assertJsonPath('story.moral_id', 'Sedikit istirahat baik untuk semua orang.');
        $created->assertJsonPath('story.author_origin_id', 'Inggris, 1908');
        $this->assertNotEmpty($created->json('story.summary_id'));
        $id = $created->json('story.id');

        // Re-posting the same slug stays idempotent: same story, nothing changed.
        $again = $this->postJson(self::API, ['title_id' => 'Judul Lain'] + $payload, $this->key())->assertOk();
        $this->assertTrue($again->json('existing'));
        $this->assertSame($id, $again->json('story.id'));
        $this->assertSame('Malam Angin di Pohon Dedalu', BedtimeStory::query()->findOrFail($id)->title_id);

        $this->get(self::SITE.'/id/dongeng/malam-angin-di-pohon-dedalu')->assertOk()->assertSee('Mole sudah lelah bersih-bersih rumah.');

        // PATCH just the Indonesian moral; the pair stays valid.
        $this->patchJson(self::API.'/'.$id, ['moral_id' => 'Istirahat itu penting.'], $this->key())
            ->assertOk()->assertJsonPath('story.moral_id', 'Istirahat itu penting.');

        // Clearing both fields removes the Indonesian page.
        $this->patchJson(self::API.'/'.$id, ['title_id' => null, 'body_id' => null], $this->key())
            ->assertOk()
            ->assertJsonPath('story.has_translation', false)
            ->assertJsonPath('story.url_id', null)
            ->assertJsonPath('story.slug_id', null);
        $this->get(self::SITE.'/id/dongeng/malam-angin-di-pohon-dedalu')->assertNotFound();
    }

    public function test_api_adds_translation_to_existing_story_with_patch(): void
    {
        $story = BedtimeStory::query()->where('slug', 'the-ugly-duckling')->firstOrFail();

        $this->patchJson(self::API.'/'.$story->id, [
            'title_id' => 'Itik Buruk Rupa',
            'body_id' => "Di sebuah peternakan, telur-telur menetas.\n\nSatu anak itik tampak berbeda.",
            'moral_id' => 'Setiap anak tumbuh dengan caranya sendiri.',
        ], $this->key())
            ->assertOk()
            ->assertJsonPath('story.slug_id', 'itik-buruk-rupa')
            ->assertJsonPath('story.has_translation', true)
            ->assertJsonPath('story.title', 'The Ugly Duckling');

        $this->get(self::SITE.'/id/dongeng/itik-buruk-rupa')->assertOk()->assertSee('Itik Buruk Rupa');
        $this->get(self::SITE.'/bed-time-stories/the-ugly-duckling')->assertOk()->assertSee('The Ugly Duckling');
    }

    public function test_api_rejects_half_translations_html_and_duplicate_slug_id(): void
    {
        $base = [
            'title' => 'Half Story',
            'author' => 'Aesop',
            'body' => 'A plain English body for the story.',
        ];

        $this->postJson(self::API, $base + ['title_id' => 'Cerita Setengah'], $this->key())
            ->assertStatus(422)->assertJsonValidationErrors('body_id');
        $this->postJson(self::API, $base + ['body_id' => 'Isi cerita saja.'], $this->key())
            ->assertStatus(422)->assertJsonValidationErrors('title_id');

        $html = $this->postJson(self::API, $base + ['title_id' => 'Cerita', 'body_id' => 'Isi <b>tebal</b>.'], $this->key())
            ->assertStatus(422);
        $this->assertStringContainsString('HTML', (string) $html->json('message'));

        $story = BedtimeStory::query()->where('slug', 'the-ugly-duckling')->firstOrFail();
        $this->patchJson(self::API.'/'.$story->id, ['title_id' => 'Hanya Judul'], $this->key())
            ->assertStatus(422)->assertJsonValidationErrors('body_id');

        $this->translateLion();
        $this->patchJson(self::API.'/'.$story->id, [
            'title_id' => 'Itik', 'body_id' => 'Isi cerita.', 'slug_id' => 'singa-dan-tikus',
        ], $this->key())->assertStatus(422)->assertJsonValidationErrors('slug_id');

        $this->assertNull($story->fresh()->title_id);
    }

    public function test_admin_form_saves_indonesian_fields(): void
    {
        $admin = User::factory()->admin()->create(['email' => 'admin@example.test']);
        $story = BedtimeStory::query()->where('slug', 'the-ugly-duckling')->firstOrFail();

        $this->actingAs($admin)->get(self::SITE.'/admin/bedtime-stories/'.$story->id)
            ->assertOk()
            ->assertSee('Versi Bahasa Indonesia (opsional)')
            ->assertSee('name="title_id"', false)
            ->assertSee('name="body_id"', false)
            ->assertSee('name="moral_id"', false);

        $this->actingAs($admin)->put(self::SITE.'/admin/bedtime-stories/'.$story->id, [
            'title' => $story->title,
            'slug' => $story->slug,
            'author' => $story->author,
            'author_origin' => $story->author_origin,
            'adapter' => $story->adapter,
            'language' => 'en',
            'body' => $story->body,
            'moral' => $story->moral,
            'status' => 'published',
            'title_id' => 'Itik Buruk Rupa',
            'slug_id' => '',
            'author_origin_id' => 'Denmark, 1843',
            'body_id' => "Telur-telur menetas.\n\nSatu anak itik berbeda.",
            'moral_id' => 'Setiap anak istimewa.',
        ])->assertRedirect(route('panel.bedtime.edit', $story->id));

        $fresh = $story->fresh();
        $this->assertSame('itik-buruk-rupa', $fresh->slug_id);
        $this->assertSame('Setiap anak istimewa.', $fresh->moral_id);

        $this->actingAs($admin)->put(self::SITE.'/admin/bedtime-stories/'.$story->id, [
            'title' => $story->title,
            'slug' => $story->slug,
            'author' => $story->author,
            'language' => 'en',
            'body' => $story->body,
            'status' => 'published',
            'title_id' => 'Itik Buruk Rupa',
            'body_id' => '',
        ])->assertSessionHasErrors('body_id');
    }
}
