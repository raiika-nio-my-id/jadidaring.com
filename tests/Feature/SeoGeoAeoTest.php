<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\CompanyProfile;
use App\Support\Seo;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

/** Search, AI-answer and LLM readiness: llms.txt, robots.txt, the brand entity graph and per-page JSON-LD. */
class SeoGeoAeoTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const BASE = 'https://jadidaring.test';

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /** @return list<array<string, mixed>> every JSON-LD node on the page (graphs flattened) */
    private function ld(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $this->assertNotEmpty($m[1], 'page has no JSON-LD');
        $nodes = [];

        foreach ($m[1] as $raw) {
            $data = json_decode($raw, true);
            $this->assertIsArray($data, 'invalid JSON-LD: '.json_last_error_msg());
            $this->assertSame('https://schema.org', $data['@context'] ?? null);
            foreach (isset($data['@graph']) ? $data['@graph'] : [$data] as $node) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    /** @return array<string, mixed> */
    private function node(array $nodes, string $type): array
    {
        foreach ($nodes as $n) {
            if (($n['@type'] ?? null) === $type) {
                return $n;
            }
        }
        $this->fail("No {$type} node in JSON-LD");
    }

    private function article(array $over = []): Article
    {
        return Article::query()->create($over + [
            'topic' => 'teknologi', 'slug' => 'artikel-seo-uji', 'title' => 'Artikel uji SEO yang judulnya cukup panjang supaya dipotong di tag title mesin pencari',
            'summary' => str_repeat('Ringkasan artikel uji untuk mesin jawaban dan pencarian. ', 6),
            'body' => "Poin penting\n- Satu hal penting\n- Dua hal penting\n\nParagraf pertama yang cukup panjang untuk dibaca.\n\nParagraf kedua.",
            'sources' => [
                ['url' => 'https://contoh.example/berita-a', 'title' => 'Berita A', 'domain' => 'contoh.example'],
                ['url' => 'https://lain.example/berita-b', 'title' => 'Berita B', 'domain' => 'lain.example'],
            ],
            'status' => 'published', 'published_at' => now()->subHour(),
        ]);
    }

    public function test_llms_txt_is_plain_markdown_with_sections_sitemaps_and_latest_content(): void
    {
        $a = $this->article();

        $res = $this->get(self::SITE.'/llms.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8');
        $body = $res->getContent();

        $this->assertStringStartsWith("# Jadidaring\n\n> ", $body);
        $this->assertStringContainsString('Jaring atau Jadi Daring', $body);
        $this->assertStringContainsString('English:', $body);
        foreach (['/berita', '/game', '/bed-time-stories', '/tentang', '/redaksi', '/kebijakan-redaksi', '/kebijakan-koreksi', '/kontak', '/sitemap.xml', '/news-sitemap.xml', '/berita/rss.xml', '/berita/teknologi'] as $path) {
            $this->assertStringContainsString('('.self::BASE.$path.')', $body, $path);
        }
        $this->assertStringContainsString('('.self::BASE.'/berita/teknologi/'.$a->slug.')', $body);
        $this->assertStringContainsString('## Bed Time Stories terbaru', $body);
        $this->assertStringNotContainsString('<html', $body);
    }

    public function test_robots_names_search_and_ai_crawlers_keeps_private_paths_out_and_lists_both_sitemaps(): void
    {
        $body = $this->get(self::SITE.'/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=utf-8')->getContent();

        foreach (['Googlebot', 'Bingbot', 'OAI-SearchBot', 'GPTBot', 'PerplexityBot', 'ClaudeBot', 'Claude-SearchBot', 'Google-Extended', 'Applebot-Extended'] as $bot) {
            $this->assertStringContainsString("User-agent: {$bot}\n", $body);
        }

        // Each group (named bots, AdSense crawlers, *) must carry the private rules itself: a bot obeys only its own group.
        $groups = preg_split('/\n\n(?=User-agent)/', $body) ?: [];
        $ruleGroups = array_values(array_filter($groups, fn (string $g): bool => str_contains($g, 'User-agent:')));
        $this->assertCount(3, $ruleGroups);
        foreach ($ruleGroups as $g) {
            foreach (['Allow: /', 'Disallow: /api/', 'Disallow: /admin', 'Disallow: /panel', 'Disallow: /akun', 'Disallow: /*?q='] as $rule) {
                $this->assertStringContainsString($rule."\n", $g);
            }
        }
        $this->assertStringContainsString("User-agent: *\n", $body);
        $this->assertStringContainsString('Sitemap: '.self::BASE."/sitemap.xml\n", $body);
        $this->assertStringContainsString('Sitemap: '.self::BASE."/news-sitemap.xml\n", $body);
    }

    public function test_homepage_has_one_h1_and_the_brand_entity_graph(): void
    {
        $html = $this->get(self::SITE.'/')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $nodes = $this->ld($html);
        $org = $this->node($nodes, 'Organization');
        $site = $this->node($nodes, 'WebSite');

        $this->assertSame(self::BASE.'/#organization', $org['@id']);
        $this->assertSame('Jadidaring', $org['name']);
        $this->assertSame(['Jaring', 'Jadi Daring'], $org['alternateName']);
        $this->assertSame(self::BASE.'/marketing/images/logo-512.png', $org['logo']['url']);
        $this->assertSame(Seo::SAME_AS, $org['sameAs']);
        $this->assertSame(self::BASE.'/#website', $site['@id']);
        $this->assertSame(['@id' => self::BASE.'/#organization'], $site['publisher']);
        $this->assertSame(self::BASE.'/berita?q={search_term_string}', $site['potentialAction']['target']['urlTemplate']);
    }

    public function test_news_article_json_ld_is_answer_engine_ready_and_title_and_description_are_capped(): void
    {
        $a = $this->article();
        $html = $this->get(self::SITE.'/berita/teknologi/'.$a->slug)->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $this->assertStringContainsString('>'.$a->title.'</h1>', $html);

        preg_match('#<title>(.*?)</title>#', $html, $t);
        $title = html_entity_decode($t[1]);
        $this->assertStringNotContainsString('…', $title);
        $this->assertLessThanOrEqual(max(Seo::TITLE_MAX, Seo::TITLE_HEAD_MAX), mb_strlen($title));
        $this->assertStringStartsWith(rtrim($title), $a->title);
        preg_match('#<meta name="description" content="([^"]*)">#', $html, $d);
        $this->assertLessThanOrEqual(155, mb_strlen(html_entity_decode($d[1])));

        $nodes = $this->ld($html);
        $n = $this->node($nodes, 'NewsArticle');
        $this->assertSame($a->title, $n['headline']);
        $this->assertSame('id-ID', $n['inLanguage']);
        $this->assertTrue($n['isAccessibleForFree']);
        $this->assertSame('Teknologi', $n['articleSection']);
        $this->assertContains('Teknologi', $n['keywords']);
        $this->assertGreaterThan(10, $n['wordCount']);
        $this->assertSame(['.news-article h1', '.news-lead', '.news-keypoints'], $n['speakable']['cssSelector']);
        $this->assertSame(['https://contoh.example/berita-a', 'https://lain.example/berita-b'], array_column($n['citation'], 'url'));
        $this->assertSame(self::BASE.'/#organization', $n['publisher']['@id']);
        $this->assertSame(self::BASE.'/redaksi', $n['author']['url']);
        $this->assertSame(['@id' => self::BASE.'/#website'], $n['isPartOf']);
        $this->assertCount(4, $this->node($nodes, 'BreadcrumbList')['itemListElement']);
        foreach (['.news-lead', '.news-keypoints'] as $sel) {
            $this->assertStringContainsString('class="'.substr($sel, 1).'"', $html);
        }
    }

    public function test_article_without_key_points_does_not_point_speakable_at_a_missing_box(): void
    {
        $a = $this->article(['slug' => 'tanpa-poin', 'body' => "Paragraf satu.\n\nParagraf dua."]);
        $n = $this->node($this->ld($this->get(self::SITE.'/berita/teknologi/'.$a->slug)->getContent()), 'NewsArticle');

        $this->assertSame(['.news-article h1', '.news-lead'], $n['speakable']['cssSelector']);
    }

    public function test_bedtime_story_is_a_short_story_for_children_in_its_real_language(): void
    {
        $html = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));

        $nodes = $this->ld($html);
        $s = $this->node($nodes, 'ShortStory');
        $this->assertSame('en', $s['inLanguage']);
        $this->assertSame('Bedtime Story', $s['genre']);
        $this->assertSame('PeopleAudience', $s['audience']['@type']);
        $this->assertTrue($s['isAccessibleForFree']);
        $this->assertSame('Person', $s['author']['@type']);
        $this->assertNotSame('', trim($s['author']['name']));
        $this->assertSame(self::BASE.'/#organization', $s['publisher']['@id']);
        $this->assertArrayHasKey('speakable', $s);
        $this->assertSame('BreadcrumbList', $this->node($nodes, 'BreadcrumbList')['@type']);
        $this->assertStringContainsString('lang="en"', $html);
    }

    public function test_language_guess_prefers_text_evidence_over_a_wrong_tag(): void
    {
        $id = 'Pada suatu hari ada seekor kancil yang sedang berjalan di hutan dan dia melihat buaya di sungai itu dengan mereka yang tidak tahu.';
        $en = 'Once upon a time the lion was sleeping and a little mouse ran over his face, and he woke up with a roar that was loud.';

        $this->assertSame('id-ID', Seo::language($id, 'en'));
        $this->assertSame('en', Seo::language($en, 'id'));
        $this->assertSame('en', Seo::language('Halo', 'en'));
        $this->assertSame('id-ID', Seo::language('Halo', 'id'));
    }

    public function test_title_and_description_helpers_keep_short_text_and_cut_long_text_at_boundaries(): void
    {
        $this->assertSame('Berita — Jadidaring', Seo::title('Berita — Jadidaring'));
        $this->assertSame('Jadidaring', Seo::title(null));
        $long = Seo::title(str_repeat('kata ', 30).'— Jadidaring');
        $this->assertStringNotContainsString('…', $long);
        $this->assertStringNotContainsString('Jadidaring', $long);
        $this->assertLessThanOrEqual(Seo::TITLE_HEAD_MAX, mb_strlen($long));

        $this->assertSame('Pendek.', Seo::description('Pendek.'));
        $two = str_repeat('Kalimat pertama yang lumayan panjang sekali ini. ', 2).str_repeat('lanjut ', 20);
        $this->assertStringEndsWith('ini.', Seo::description($two));
        $this->assertLessThanOrEqual(155, mb_strlen(Seo::description(str_repeat('katakata ', 40))));
        $this->assertStringEndsWith('…', Seo::description(str_repeat('katakata ', 40)));
    }

    public function test_game_page_video_game_has_preview_image_free_offer_and_breadcrumbs(): void
    {
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium']);

        $html = $this->get(self::SITE.'/game/drawquarium')->assertOk()->getContent();
        $nodes = $this->ld($html);
        $g = $this->node($nodes, 'VideoGame');

        $this->assertSame('Game', $g['applicationCategory']);
        $this->assertSame('Web Browser', $g['operatingSystem']);
        $this->assertSame('id', $g['inLanguage']);
        $this->assertSame(['@type' => 'Offer', 'price' => '0', 'priceCurrency' => 'IDR'], array_intersect_key($g['offers'], array_flip(['@type', 'price', 'priceCurrency'])));
        $this->assertStringStartsWith(self::BASE.'/images/games/drawquarium.webp?v=', $g['image']['url']);
        $this->assertSame('MultiPlayer', $g['playMode']);
        $this->assertNotSame('', $g['name']);
        $this->assertCount(3, $this->node($nodes, 'BreadcrumbList')['itemListElement']);
        $this->assertStringContainsString('<meta property="og:image" content="'.self::BASE.'/images/games/drawquarium.webp?v=', $html);
        $this->assertStringContainsString('<meta property="og:image:width" content="640">', $html);
    }

    public function test_game_catalog_has_item_list_of_visible_games_and_one_h1(): void
    {
        CompanyProfile::factory()->game()->published()->create(['subdomain' => 'drawquarium']);

        $html = $this->get(self::SITE.'/game')->assertOk()->getContent();
        $this->assertSame(1, preg_match_all('/<h1[\s>]/', $html));
        $page = $this->node($this->ld($html), 'CollectionPage');

        $this->assertSame('ItemList', $page['mainEntity']['@type']);
        $this->assertContains(self::BASE.'/game/drawquarium', array_column($page['mainEntity']['itemListElement'], 'url'));
        $this->assertSame(1, $page['mainEntity']['itemListElement'][0]['position']);
    }

    public function test_game_search_page_emits_no_catalog_item_list(): void
    {
        $html = $this->get(self::SITE.'/game?q=zzz')->assertOk()->getContent();
        $this->assertStringNotContainsString('"CollectionPage"', $html);
    }
}
