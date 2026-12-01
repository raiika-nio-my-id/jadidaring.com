<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CompanyProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Breadcrumb items, article meta description + visible FAQ, demo noindex, topic intro. */
class SeoDecemberTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const API = 'http://jadidaring.test/api/admin/news/articles';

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

    private function article(array $over = []): Article
    {
        return Article::query()->create($over + [
            'topic' => 'gaming', 'slug' => 'gta-uji-faq', 'title' => 'Judul artikel gaming untuk uji SEO Desember',
            'summary' => 'Ringkasan artikel gaming yang dipakai sebagai lead dan cadangan deskripsi meta halaman.',
            'body' => "Paragraf pertama yang cukup panjang untuk dibaca.\n\nParagraf kedua.",
            'sources' => [
                ['url' => 'https://contoh.example/a', 'title' => 'A', 'domain' => 'contoh.example'],
                ['url' => 'https://lain.example/b', 'title' => 'B', 'domain' => 'lain.example'],
            ],
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function ld(string $html, string $type): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $out = [];
        foreach ($m[1] as $raw) {
            $data = json_decode($raw, true);
            $this->assertIsArray($data);
            foreach ($data['@graph'] ?? [$data] as $node) {
                if (($node['@type'] ?? null) === $type) {
                    $out[] = $node;
                }
            }
        }

        return $out;
    }

    private function assertBreadcrumbsComplete(string $html): void
    {
        $lists = $this->ld($html, 'BreadcrumbList');
        $this->assertNotEmpty($lists, 'no BreadcrumbList');
        foreach ($lists as $list) {
            foreach ($list['itemListElement'] as $i => $item) {
                $this->assertSame($i + 1, $item['position']);
                $this->assertNotSame('', trim((string) ($item['name'] ?? '')), 'ListItem without name');
                $this->assertMatchesRegularExpression('#^https://#', (string) ($item['item'] ?? ''), 'ListItem without absolute item URL');
            }
        }
    }

    public function test_every_breadcrumb_item_has_a_name_and_an_absolute_item_url(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();
        $this->assertBreadcrumbsComplete($html);
        $last = end($this->ld($html, 'BreadcrumbList')[0]['itemListElement']);
        $this->assertSame('https://jadidaring.test'.$a->url(), $last['item']);

        $this->assertBreadcrumbsComplete($this->get(self::SITE.'/game')->assertOk()->getContent());
    }

    public function test_meta_description_overrides_the_summary_and_faq_renders_visibly_with_faqpage(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertSame([], $this->ld($html, 'FAQPage'));
        $this->assertStringNotContainsString('class="clay-card clay-card--sky news-faq"', $html);

        $this->patchJson(self::API.'/'.$a->id, [
            'meta_description' => 'Deskripsi meta khusus yang langsung menjawab pertanyaan pembaca di hasil pencarian Google.',
            'faq' => [['q' => 'Apakah bisa di PS4?', 'a' => 'Tidak, hanya PS5 & Xbox Series X|S.'], ['q' => 'Ukuran file?', 'a' => 'Hingga 212 GB.']],
        ], $this->key())->assertOk()->assertJsonPath('article.faq.0.q', 'Apakah bisa di PS4?');

        $html = $this->get(self::SITE.$a->url())->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="description" content="Deskripsi meta khusus yang langsung menjawab pertanyaan pembaca di hasil pencarian Google.">', $html);
        $this->assertStringContainsString('class="news-lead" data-tts-item>Ringkasan artikel gaming', $html);
        $this->assertStringContainsString('<h3 class="news-faq__q">Apakah bisa di PS4?</h3>', $html);
        $this->assertStringContainsString('Tidak, hanya PS5 &amp; Xbox Series X|S.', $html);
        $faq = $this->ld($html, 'FAQPage');
        $this->assertCount(1, $faq);
        $this->assertSame('Ukuran file?', $faq[0]['mainEntity'][1]['name']);
        $this->assertSame('Hingga 212 GB.', $faq[0]['mainEntity'][1]['acceptedAnswer']['text']);

        // Clearing removes the block and the schema together.
        $this->patchJson(self::API.'/'.$a->id, ['faq' => null, 'meta_description' => null], $this->key())->assertOk();
        $html = $this->get(self::SITE.$a->url())->getContent();
        $this->assertSame([], $this->ld($html, 'FAQPage'));
        $this->assertStringNotContainsString('class="news-faq__q"', $html);
        $this->assertStringContainsString('<meta name="description" content="Ringkasan artikel gaming', $html);

        $this->patchJson(self::API.'/'.$a->id, ['faq' => [['q' => 'x']]], $this->key())->assertUnprocessable();
        $this->patchJson(self::API.'/'.$a->id, ['meta_description' => str_repeat('a', 156)], $this->key())->assertUnprocessable();
    }

    public function test_admin_index_pages_past_500_with_after_id(): void
    {
        $a = $this->article();
        $b = $this->article(['slug' => 'kedua-uji']);
        $ids = collect($this->getJson(self::API.'?after_id='.$a->id, $this->key())->assertOk()->json('articles'))->pluck('id')->all();
        $this->assertSame([$b->id], $ids);
    }

    public function test_demo_pages_are_noindex_follow_and_absent_from_sitemaps_but_not_robots_blocked(): void
    {
        CompanyProfile::factory()->published()->create(['subdomain' => 'demo3', 'html' => '<html><head><meta name="robots" content="index,follow"><title>Bowl Kitchen</title></head><body>Bowl</body></html>']);
        CompanyProfile::factory()->published()->create(['subdomain' => 'demo12', 'html' => '<html><head><title>Guild</title></head><body>Guild</body></html>']);
        CompanyProfile::factory()->published()->create(['subdomain' => 'toko', 'html' => '<html><head><title>Toko</title></head><body>Toko</body></html>']);

        foreach (['demo3', 'demo12'] as $demo) {
            $res = $this->get(self::SITE.'/'.$demo.'/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, follow');
            $html = $res->getContent();
            $this->assertSame(1, substr_count($html, 'name="robots"'));
            $this->assertStringContainsString('<meta name="robots" content="noindex, follow">', $html);
            $this->assertStringNotContainsString('<loc>', $this->get(self::SITE.'/'.$demo.'/sitemap.xml')->assertOk()->getContent());
        }

        $toko = $this->get(self::SITE.'/toko/')->assertOk();
        $this->assertFalse($toko->headers->has('X-Robots-Tag'));
        $this->assertStringNotContainsString('noindex', $toko->getContent());
        $this->assertStringContainsString('<loc>', $this->get(self::SITE.'/toko/sitemap.xml')->getContent());

        $this->assertStringNotContainsString('demo', $this->get(self::SITE.'/sitemap.xml')->assertOk()->getContent());
        $robots = $this->get(self::SITE.'/robots.txt')->assertOk()->getContent();
        $this->assertDoesNotMatchRegularExpression('#Disallow:\s*/demo#i', $robots);
    }

    public function test_gaming_topic_has_a_visible_intro_with_featured_links_only_on_page_one(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.'/berita/gaming')->assertOk()->getContent();
        $this->assertStringContainsString('class="clay-card clay-card--lavender topic-intro"', $html);
        $this->assertStringContainsString('Berita gaming terbaru hari ini', $html);
        $this->assertStringContainsString('<li><a href="'.$a->url().'">'.e($a->title).'</a></li>', $html);

        $this->assertStringNotContainsString('class="clay-card clay-card--lavender topic-intro"', $this->get(self::SITE.'/berita/gaming?urut=populer')->getContent());
        $this->assertStringNotContainsString('class="clay-card clay-card--lavender topic-intro"', $this->get(self::SITE.'/berita/gaming?q=judul')->getContent());
        $this->assertStringNotContainsString('class="clay-card clay-card--lavender topic-intro"', $this->get(self::SITE.'/berita/politik')->getContent());
    }
}
