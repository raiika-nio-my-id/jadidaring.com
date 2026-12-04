<?php

namespace Tests\Feature;

use App\Models\Article;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** GET /api/admin/news/articles: newest first, paginated, backward-compatible filters. */
class AdminNewsIndexTest extends TestCase
{
    use RefreshDatabase;

    private const API = 'http://jadidaring.test/api/admin/news/articles';

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    /** @param  array<string, mixed>  $over */
    private function article(array $over = []): Article
    {
        $n = Article::query()->count() + 1;

        return Article::query()->create($over + [
            'topic' => 'teknologi',
            'slug' => 'uji-daftar-'.$n,
            'title' => 'Artikel uji daftar '.$n,
            'summary' => 'Ringkasan artikel uji untuk daftar admin yang cukup panjang.',
            'body' => "Paragraf pertama yang cukup panjang untuk dibaca.\n\nParagraf kedua.",
            'sources' => [
                ['url' => 'https://contoh.example/a', 'title' => 'A', 'domain' => 'contoh.example'],
                ['url' => 'https://lain.example/b', 'title' => 'B', 'domain' => 'lain.example'],
            ],
            'status' => 'published',
            'published_at' => now()->subHours(3 - $n),
        ]);
    }

    public function test_list_is_newest_first_and_includes_meta(): void
    {
        $old = $this->article(['published_at' => now()->subDays(2), 'slug' => 'lama']);
        $mid = $this->article(['published_at' => now()->subDay(), 'slug' => 'tengah']);
        $new = $this->article(['published_at' => now()->subHour(), 'slug' => 'baru']);

        $res = $this->getJson(self::API, $this->key())->assertOk();
        $this->assertSame([$new->id, $mid->id, $old->id], collect($res->json('articles'))->pluck('id')->all());
        $this->assertSame([
            'total' => 3,
            'page' => 1,
            'per_page' => 500,
            'last_page' => 1,
            'next_page' => null,
        ], $res->json('meta'));
        $this->assertFalse($res->json('articles.0.has_meter'));
        $this->assertArrayNotHasKey('body', $res->json('articles.0'));
    }

    public function test_same_published_at_breaks_ties_by_id_desc(): void
    {
        $at = now()->subHour();
        $a = $this->article(['published_at' => $at, 'slug' => 'satu']);
        $b = $this->article(['published_at' => $at, 'slug' => 'dua']);

        $ids = collect($this->getJson(self::API, $this->key())->assertOk()->json('articles'))->pluck('id')->all();
        $this->assertSame([$b->id, $a->id], $ids);
    }

    public function test_page_and_per_page_paginate_and_cap_at_500(): void
    {
        $old = $this->article(['published_at' => now()->subDays(2), 'slug' => 'lama']);
        $mid = $this->article(['published_at' => now()->subDay(), 'slug' => 'tengah']);
        $new = $this->article(['published_at' => now()->subHour(), 'slug' => 'baru']);

        $page1 = $this->getJson(self::API.'?per_page=2', $this->key())->assertOk();
        $this->assertSame([$new->id, $mid->id], collect($page1->json('articles'))->pluck('id')->all());
        $this->assertSame(3, $page1->json('meta.total'));
        $this->assertSame(2, $page1->json('meta.per_page'));
        $this->assertSame(2, $page1->json('meta.last_page'));
        $this->assertSame(2, $page1->json('meta.next_page'));

        $page2 = $this->getJson(self::API.'?per_page=2&page=2', $this->key())->assertOk();
        $this->assertSame([$old->id], collect($page2->json('articles'))->pluck('id')->all());
        $this->assertNull($page2->json('meta.next_page'));

        $capped = $this->getJson(self::API.'?per_page=999', $this->key())->assertOk();
        $this->assertSame(500, $capped->json('meta.per_page'));
        $this->assertCount(3, $capped->json('articles'));
    }

    public function test_after_id_still_returns_newer_ids(): void
    {
        $a = $this->article();
        $b = $this->article(['slug' => 'kedua-uji']);
        $ids = collect($this->getJson(self::API.'?after_id='.$a->id, $this->key())->assertOk()->json('articles'))->pluck('id')->all();
        $this->assertSame([$b->id], $ids);
    }

    public function test_status_full_missing_meter_and_since_filters(): void
    {
        $withMeter = $this->article([
            'slug' => 'dengan-meter',
            'published_at' => now()->subHours(2),
            'meter_label' => 'Seberapa parah musibahnya?',
            'meter_value' => 70,
            'meter_min_label' => 'Ringan',
            'meter_max_label' => 'Sangat parah',
            'meter_reason' => 'Berdasarkan sumber yang dikutip, dampaknya merata di pusat kota.',
            'meter_tone' => 'bad_high',
        ]);
        $recent = $this->article(['slug' => 'tanpa-meter', 'published_at' => now()->subHour()]);
        $draft = $this->article(['slug' => 'draf-saja', 'status' => 'draft', 'published_at' => null]);

        $this->getJson(self::API.'?status=draft', $this->key())->assertOk()->assertJsonCount(1, 'articles')->assertJsonPath('articles.0.id', $draft->id);

        $missing = $this->getJson(self::API.'?missing_meter=1', $this->key())->assertOk();
        $this->assertSame([$recent->id, $draft->id], collect($missing->json('articles'))->pluck('id')->all());

        $since = $this->getJson(self::API.'?since='.urlencode(now()->subMinutes(90)->toIso8601String()), $this->key())->assertOk();
        $this->assertSame([$recent->id], collect($since->json('articles'))->pluck('id')->all());

        $full = $this->getJson(self::API.'?full=1', $this->key())->assertOk();
        $this->assertTrue($full->json('articles.1.has_meter'));
        $this->assertSame($withMeter->id, $full->json('articles.1.id'));
        $this->assertNotEmpty($full->json('articles.0.body'));

        $this->getJson(self::API.'?since=bukan-tanggal', $this->key())->assertUnprocessable();
    }
}
