<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\User;
use App\Services\ArticleMeter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Per-article AI impact meter: stored fields, no LLM at request time, hidden when unset. */
class ArticleMeterTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
        config(['singlepage.members_only_games' => '', 'singlepage.git_games' => '']);
    }

    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    /** @param  array<string, mixed>  $over */
    private function article(array $over = []): Article
    {
        return Article::query()->create($over + [
            'topic' => 'musibah',
            'slug' => 'banjir-uji-meter',
            'title' => 'Banjir besar merendam ratusan rumah di kota',
            'summary' => 'Ringkasan artikel musibah yang cukup panjang untuk uji meteran AI.',
            'body' => "Paragraf pertama yang cukup panjang untuk dibaca.\n\nParagraf kedua.",
            'sources' => [
                ['url' => 'https://contoh.example/a', 'title' => 'A', 'domain' => 'contoh.example'],
                ['url' => 'https://lain.example/b', 'title' => 'B', 'domain' => 'lain.example'],
            ],
            'status' => 'published',
            'published_at' => now()->subHour(),
        ]);
    }

    /** @return array<string, mixed> */
    private function meter(array $over = []): array
    {
        return $over + [
            'meter_label' => 'Seberapa parah musibahnya?',
            'meter_value' => 72,
            'meter_min_label' => 'Ringan',
            'meter_max_label' => 'Sangat parah',
            'meter_reason' => 'Banjir merendam ratusan rumah di pusat kota, menurut sumber yang dikutip artikel ini.',
            'meter_tone' => 'bad_high',
        ];
    }

    public function test_band_labels_map_five_ranges(): void
    {
        $this->assertSame('Rendah', ArticleMeter::bandLabel(0));
        $this->assertSame('Rendah', ArticleMeter::bandLabel(19));
        $this->assertSame('Cukup rendah', ArticleMeter::bandLabel(20));
        $this->assertSame('Sedang', ArticleMeter::bandLabel(50));
        $this->assertSame('Cukup tinggi', ArticleMeter::bandLabel(72));
        $this->assertSame('Tinggi', ArticleMeter::bandLabel(80));
        $this->assertSame('Tinggi', ArticleMeter::bandLabel(100));
    }

    public function test_meter_card_is_hidden_when_fields_are_null(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();

        $this->assertStringNotContainsString('class="clay-card clay-card--sky news-meter"', $html);
        $this->assertStringNotContainsString('Penilaian AI, bukan data resmi', $html);
        $this->assertStringNotContainsString('>Kenapa?</summary>', $html);
    }

    public function test_meter_card_renders_after_the_lead_when_set(): void
    {
        $a = $this->article($this->meter());
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();

        $this->assertStringContainsString('class="clay-card clay-card--sky news-meter"', $html);
        $this->assertStringContainsString('data-tone="bad_high"', $html);
        $this->assertStringContainsString('Seberapa parah musibahnya?', $html);
        $this->assertStringContainsString('Cukup tinggi', $html);
        $this->assertStringContainsString('>72</span>', $html);
        $this->assertStringContainsString('Ringan', $html);
        $this->assertStringContainsString('Sangat parah', $html);
        $this->assertStringContainsString('Penilaian AI, bukan data resmi', $html);
        $this->assertStringContainsString('Kenapa?', $html);
        $this->assertStringContainsString('Banjir merendam ratusan rumah', $html);
        $this->assertStringContainsString('role="meter"', $html);
        $this->assertStringContainsString('aria-valuenow="72"', $html);

        $lead = strpos($html, 'class="news-lead"');
        $meter = strpos($html, 'class="clay-card clay-card--sky news-meter"');
        $body = strpos($html, 'class="news-body"');
        $this->assertNotFalse($lead);
        $this->assertNotFalse($meter);
        $this->assertNotFalse($body);
        $this->assertLessThan($meter, $lead);
        $this->assertLessThan($body, $meter);
    }

    public function test_admin_api_sets_and_clears_meter(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id;

        $this->patchJson($api, $this->meter())->assertStatus(401);
        $this->patchJson($api, $this->meter(), $this->key())
            ->assertOk()
            ->assertJsonPath('article.meter.label', 'Seberapa parah musibahnya?')
            ->assertJsonPath('article.meter.value', 72)
            ->assertJsonPath('article.meter.min', 'Ringan')
            ->assertJsonPath('article.meter.max', 'Sangat parah')
            ->assertJsonPath('article.meter.tone', 'bad_high')
            ->assertJsonPath('article.meter.band', 'Cukup tinggi');

        $this->get(self::SITE.$a->url())->assertOk()->assertSee('Seberapa parah musibahnya?')->assertSee('Penilaian AI, bukan data resmi');

        $this->patchJson($api, [
            'meter_label' => null,
            'meter_value' => null,
            'meter_min_label' => null,
            'meter_max_label' => null,
            'meter_reason' => null,
            'meter_tone' => null,
        ], $this->key())->assertOk()->assertJsonPath('article.meter', null);

        $a->refresh();
        $this->assertNull($a->meter_label);
        $this->assertNull($a->meter_value);
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();
        $this->assertStringNotContainsString('class="clay-card clay-card--sky news-meter"', $html);
        $this->assertStringNotContainsString('Penilaian AI, bukan data resmi', $html);
    }

    public function test_admin_api_rejects_partial_and_invalid_meter(): void
    {
        $a = $this->article();
        $api = self::SITE.'/api/admin/news/articles/'.$a->id;

        $this->patchJson($api, ['meter_label' => 'Seberapa parah musibahnya?'], $this->key())->assertStatus(422);
        $this->patchJson($api, $this->meter(['meter_value' => 101]), $this->key())->assertStatus(422);
        $this->patchJson($api, $this->meter(['meter_label' => 'Hai']), $this->key())->assertStatus(422);
        $this->patchJson($api, $this->meter(['meter_tone' => 'rainbow']), $this->key())->assertStatus(422);
        $this->patchJson($api, $this->meter(['meter_reason' => 'Pendek']), $this->key())->assertStatus(422);
        $this->patchJson($api, $this->meter(['meter_max_label' => str_repeat('x', 25)]), $this->key())->assertStatus(422);

        $a->refresh();
        $this->assertNull($a->meter_label);
    }

    public function test_admin_api_create_accepts_meter(): void
    {
        $res = $this->postJson(self::SITE.'/api/admin/news/articles', [
            'topic' => 'ekonomi',
            'title' => 'Dolar naik, bagaimana dampaknya ke harga sehari-hari',
            'summary' => 'Ringkasan berita ekonomi yang cukup panjang untuk diuji lewat API.',
            'body' => "Poin penting\n- Dolar menguat\n- Harga impor tertekan\n\n## Dampak ke kantong\n\n".str_repeat('Harga barang impor bisa terpengaruh. ', 10),
            'status' => 'published',
            'sources' => [
                ['url' => 'https://www.antaranews.com/berita/dolar-1', 'title' => 'Antara'],
                ['url' => 'https://www.kompas.com/dolar-2', 'title' => 'Kompas'],
            ],
        ] + $this->meter([
            'meter_label' => 'Seberapa terasa di kantong?',
            'meter_value' => 45,
            'meter_min_label' => 'Tidak terasa',
            'meter_max_label' => 'Sangat terasa',
            'meter_reason' => 'Artikel ini membahas tekanan ke harga impor, tanpa menyebut perubahan harga BBM.',
            'meter_tone' => 'bad_high',
        ]), $this->key())->assertCreated();

        $res->assertJsonPath('article.meter.label', 'Seberapa terasa di kantong?')
            ->assertJsonPath('article.meter.value', 45)
            ->assertJsonPath('article.meter.band', 'Sedang');

        $path = parse_url((string) $res->json('article.url'), PHP_URL_PATH);
        $this->get(self::SITE.$path)->assertOk()->assertSee('Seberapa terasa di kantong?')->assertSee('Sedang');
    }

    public function test_panel_editor_saves_and_clears_meter(): void
    {
        $admin = User::factory()->admin()->create();
        $a = $this->article();
        $base = [
            'title' => $a->title,
            'summary' => $a->summary,
            'body' => str_repeat('Isi artikel. ', 30),
            'topic' => 'musibah',
        ];

        $this->actingAs($admin)->get(self::SITE.'/admin/berita/'.$a->id)
            ->assertOk()
            ->assertSee('Meteran AI (opsional)')
            ->assertSee('name="meter_label"', false);

        $this->actingAs($admin)->put(self::SITE.'/admin/berita/'.$a->id, $base + $this->meter())->assertRedirect();
        $a->refresh();
        $this->assertSame('Seberapa parah musibahnya?', $a->meter_label);
        $this->assertSame(72, $a->meter_value);
        $this->assertSame('bad_high', $a->meter_tone);

        $this->actingAs($admin)->put(self::SITE.'/admin/berita/'.$a->id, $base + [
            'meter_label' => '',
            'meter_value' => '',
            'meter_min_label' => '',
            'meter_max_label' => '',
            'meter_reason' => '',
            'meter_tone' => '',
        ])->assertRedirect();
        $a->refresh();
        $this->assertNull($a->meter_label);
        $this->assertNull($a->meter_value);
        $this->assertNull($a->meter_reason);
    }
}
