<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PwaTest extends TestCase
{
    use RefreshDatabase;

    public function test_manifest_is_installable_and_served_as_manifest_json(): void
    {
        $res = $this->get('http://jadidaring.test/site.webmanifest')->assertOk();
        $this->assertStringStartsWith('application/manifest+json', $res->headers->get('Content-Type'));

        $m = $res->json();
        $this->assertSame('standalone', $m['display']);
        $this->assertSame('/', $m['start_url']);
        $this->assertSame('/', $m['scope']);
        $this->assertSame('/', $m['id']);
        $this->assertSame('#F7F2EC', $m['theme_color']);
        $icons = collect($m['icons']);
        foreach (['192x192', '512x512'] as $size) {
            $icon = $icons->firstWhere('sizes', $size);
            $this->assertNotNull($icon);
            $this->assertSame('any maskable', $icon['purpose']);
        }
        $mono = $icons->firstWhere('purpose', 'monochrome');
        $this->assertNotNull($mono);
        $this->assertSame('/images/push-badge-96.png?v=1', $mono['src']);
        $this->assertSame('96x96', $mono['sizes']);
        $this->assertSame('image/png', $mono['type']);
        $this->assertFileExists(public_path(ltrim(strtok($mono['src'], '?'), '/')));
    }

    public function test_service_worker_headers_and_never_caches_content(): void
    {
        $res = $this->get('http://jadidaring.test/sw.js')->assertOk();
        $this->assertStringStartsWith('application/javascript', $res->headers->get('Content-Type'));
        $this->assertSame('/', $res->headers->get('Service-Worker-Allowed'));
        $this->assertStringContainsString('no-cache', $res->headers->get('Cache-Control'));

        $js = (string) file_get_contents(resource_path('pwa/sw.js'));
        $this->assertStringContainsString("const VERSION = 'v7'", $js);
        $this->assertStringContainsString('function isQuietHour', $js);
        $this->assertStringContainsString("silent = true", $js);
        $this->assertStringContainsString('Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)', $js);
        $this->assertStringContainsString("'/images/push-badge-96.png?v=1'", $js);
        $this->assertStringContainsString('caches.delete', $js);
        $this->assertStringContainsString('/offline.html', $js);
        $this->assertStringNotContainsString('cache.put', $js);
        $this->assertStringNotContainsString('.put(', $js);
        foreach (['api', 'admin', 'auth', 'game', 'rt'] as $skip) {
            $this->assertMatchesRegularExpression('#SKIP = /.*\b'.$skip.'\b#', $js);
        }
    }

    public function test_push_badge_is_white_silhouette_on_transparent(): void
    {
        foreach ([96, 72] as $size) {
            $path = public_path("images/push-badge-{$size}.png");
            $this->assertFileExists($path);
            [$w, $h, $type] = getimagesize($path);
            $this->assertSame([$size, $size, IMAGETYPE_PNG], [$w, $h, $type]);
            $img = imagecreatefrompng($path);
            // Corners fully transparent (Android uses only alpha), centre-ish has opaque pixels.
            $this->assertSame(127, imagecolorsforindex($img, imagecolorat($img, 0, 0))['alpha']);
            $this->assertSame(127, imagecolorsforindex($img, imagecolorat($img, $size - 1, $size - 1))['alpha']);
            $opaque = 0;
            for ($x = 0; $x < $size; $x++) {
                for ($y = 0; $y < $size; $y++) {
                    $c = imagecolorsforindex($img, imagecolorat($img, $x, $y));
                    if ($c['alpha'] === 0) {
                        $opaque++;
                        $this->assertSame([255, 255, 255], [$c['red'], $c['green'], $c['blue']]);
                    }
                }
            }
            $this->assertGreaterThan($size * $size / 10, $opaque);
        }
        $php = (string) file_get_contents(app_path('Services/WebPush.php'));
        $this->assertStringContainsString("'/images/push-badge-96.png?v=1'", $php);
        $this->assertStringNotContainsString('favicon-96x96', $php);
    }

    public function test_offline_page_exists_in_indonesian(): void
    {
        $html = (string) file_get_contents(public_path('offline.html'));
        $this->assertStringContainsString('Kamu sedang offline', $html);
        $this->assertFileExists(public_path('marketing/images/logo-mark-light.svg'));
    }

    public function test_public_pages_register_the_worker_but_admin_does_not(): void
    {
        $this->get('http://jadidaring.test/')->assertSee("register('/sw.js?v=6'", false);
        $this->get('http://jadidaring.test/berita')->assertSee("register('/sw.js?v=6'", false);
        $this->get('http://admin.jadidaring.test/login')->assertDontSee('serviceWorker', false);
    }
}
