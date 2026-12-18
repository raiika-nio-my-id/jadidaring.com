<?php

namespace Tests\Feature;

use App\Jobs\SendWebPushNotification;
use App\Models\Article;
use App\Models\BedtimeStory;
use App\Models\NewsTopic;
use App\Models\PushSubscription;
use App\Models\User;
use App\Services\WebPush;
use GuzzleHttp\Psr7\Response;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Minishlink\WebPush\VAPID;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Tests\TestCase;

/** Web Push: public subscription API, is_must_know on the news API, recipient matching, sending, UI triggers. */
class WebPushTest extends TestCase
{
    use RefreshDatabase;

    private const SITE = 'http://jadidaring.test';

    private const NEWS_API = 'http://jadidaring.test/api/admin/news';

    private const BEDTIME_API = 'http://jadidaring.test/api/admin/bedtime-stories';

    /** @var list<string> endpoints the fake push service received */
    private array $delivered = [];

    private function enablePush(): void
    {
        $keys = VAPID::createVapidKeys();
        config(['webpush.public_key' => $keys['publicKey'], 'webpush.private_key' => $keys['privateKey']]);
    }

    /** @return array{p256dh: string, auth: string} a real P-256 browser key, so payload encryption runs for real */
    private function browserKeys(): array
    {
        $key = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        $d = openssl_pkey_get_details($key)['ec'];
        $b64 = fn (string $raw): string => rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

        return ['p256dh' => $b64("\x04".str_pad($d['x'], 32, "\0", STR_PAD_LEFT).str_pad($d['y'], 32, "\0", STR_PAD_LEFT)), 'auth' => $b64(random_bytes(16))];
    }

    /** @return array<string, mixed> */
    private function subscribePayload(string $endpoint, array $prefs = []): array
    {
        return ['endpoint' => $endpoint, 'keys' => $this->browserKeys(), 'content_encoding' => 'aes128gcm'] + $prefs;
    }

    private function sub(string $name, array $prefs): PushSubscription
    {
        $endpoint = 'https://push.example.com/'.$name;
        $keys = $this->browserKeys();

        return PushSubscription::query()->create([
            'endpoint' => $endpoint, 'endpoint_hash' => PushSubscription::hashEndpoint($endpoint),
            'public_key' => $keys['p256dh'], 'auth_token' => $keys['auth'],
        ] + $prefs);
    }

    /** @param  array<string, int>  $statusByName  endpoint name => HTTP status (default 201) */
    private function fakePushService(array $statusByName = []): void
    {
        $this->delivered = [];
        $test = $this;
        $this->app->instance('webpush.http', new class($statusByName, $test) implements ClientInterface
        {
            public function __construct(private array $statuses, private WebPushTest $test) {}

            public function sendRequest(RequestInterface $request): ResponseInterface
            {
                $name = basename($request->getUri()->getPath());
                $this->test->recordDelivery((string) $request->getUri());

                return new Response($this->statuses[$name] ?? 201);
            }
        });
    }

    public function recordDelivery(string $endpoint): void
    {
        $this->delivered[] = $endpoint;
    }

    /** @return array<string, string> */
    private function key(): array
    {
        return ['X-Admin-Api-Key' => 'testing-admin-api-secret'];
    }

    /** @return array<string, mixed> */
    private function articlePayload(array $over = []): array
    {
        return array_merge([
            'topic' => 'teknologi',
            'title' => 'Laravel merilis pembaruan keamanan penting',
            'summary' => 'Pembaruan keamanan Laravel menutup celah yang dilaporkan peneliti.',
            'body' => str_repeat("Paragraf berita yang cukup panjang untuk lolos validasi.\n\n", 6),
            'sources' => [['title' => 'Laravel Blog', 'url' => 'https://blog.laravel.com/post-1'], ['title' => 'Detik', 'url' => 'https://inet.detik.com/x']],
            'status' => 'published',
        ], $over);
    }

    private function article(string $topic, bool $mustKnow, array $over = []): Article
    {
        return Article::query()->create(array_merge([
            'topic' => $topic, 'slug' => 'uji-'.$topic.'-'.uniqid(), 'title' => 'Judul berita uji notifikasi', 'summary' => 'Ringkasan berita uji.',
            'body' => 'Isi.', 'sources' => [], 'status' => 'published', 'published_at' => now()->subMinute(), 'is_must_know' => $mustKnow,
        ], $over));
    }

    public function test_config_reports_disabled_without_keys_and_lists_enabled_topics(): void
    {
        NewsTopic::query()->whereKey('gaming')->update(['enabled' => false]);

        $res = $this->getJson(self::SITE.'/api/push/config')->assertOk()
            ->assertJson(['enabled' => false, 'publicKey' => null])
            ->assertHeader('Cache-Control', 'no-store, private');

        $slugs = array_column($res->json('topics'), 'slug');
        $this->assertContains('teknologi', $slugs);
        $this->assertContains('kriminal', $slugs);
        $this->assertNotContains('gaming', $slugs);
        $this->assertSame('Teknologi', collect($res->json('topics'))->firstWhere('slug', 'teknologi')['name']);
        $this->assertArrayNotHasKey('privateKey', $res->json());
    }

    public function test_config_exposes_only_the_public_key_when_enabled(): void
    {
        $this->enablePush();

        $res = $this->getJson(self::SITE.'/api/push/config')->assertOk()->assertJson(['enabled' => true]);
        $this->assertSame(config('webpush.public_key'), $res->json('publicKey'));
        $this->assertStringNotContainsString((string) config('webpush.private_key'), $res->getContent());
    }

    public function test_subscribe_update_status_and_unsubscribe(): void
    {
        $this->enablePush();
        $endpoint = 'https://fcm.googleapis.com/fcm/send/abc123';

        $this->postJson(self::SITE.'/api/push/status', ['endpoint' => $endpoint])->assertOk()->assertJson(['subscribed' => false, 'preferences' => null]);

        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($endpoint, ['must_know' => true, 'topics' => ['teknologi', 'saham', 'teknologi']]))
            ->assertCreated()
            ->assertJson(['subscribed' => true, 'preferences' => ['must_know' => true, 'all_topics' => false, 'topics' => ['teknologi', 'saham'], 'bedtime_stories' => false]]);

        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertSame(64, strlen((string) PushSubscription::query()->value('endpoint_hash')));
        $this->assertNull(PushSubscription::query()->value('user_id'));

        // Same endpoint again = update, not a second row; all_topics clears the per-topic list.
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($endpoint, ['all_topics' => true, 'topics' => ['saham'], 'bedtime_stories' => true]))
            ->assertOk()
            ->assertJson(['preferences' => ['must_know' => false, 'all_topics' => true, 'topics' => [], 'bedtime_stories' => true]]);
        $this->assertSame(1, PushSubscription::query()->count());

        $this->postJson(self::SITE.'/api/push/status', ['endpoint' => $endpoint])->assertOk()
            ->assertJson(['subscribed' => true, 'preferences' => ['all_topics' => true, 'bedtime_stories' => true]])
            ->assertJsonMissingPath('preferences.auth_token');

        $this->postJson(self::SITE.'/api/push/unsubscribe', ['endpoint' => $endpoint])->assertOk()->assertJson(['subscribed' => false, 'deleted' => true]);
        $this->assertSame(0, PushSubscription::query()->count());
        $this->postJson(self::SITE.'/api/push/unsubscribe', ['endpoint' => $endpoint])->assertOk()->assertJson(['deleted' => false]);
    }

    public function test_unsubscribe_deletes_only_the_matching_endpoint(): void
    {
        $this->enablePush();
        $keep = 'https://fcm.googleapis.com/fcm/send/keep-one';
        $drop = 'https://fcm.googleapis.com/fcm/send/drop-one';
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($keep, ['must_know' => true]))->assertCreated();
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($drop, ['bedtime_stories' => true]))->assertCreated();
        $this->assertSame(2, PushSubscription::query()->count());

        $this->postJson(self::SITE.'/api/push/unsubscribe', ['endpoint' => $drop])
            ->assertOk()
            ->assertJson(['subscribed' => false, 'deleted' => true]);

        $this->assertSame(1, PushSubscription::query()->count());
        $this->assertTrue(PushSubscription::query()->where('endpoint', $keep)->exists());
        $this->assertFalse(PushSubscription::query()->where('endpoint', $drop)->exists());
        $this->postJson(self::SITE.'/api/push/unsubscribe', ['endpoint' => $keep])
            ->assertOk()
            ->assertJson(['deleted' => true]);
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_subscribe_validation(): void
    {
        $endpoint = 'https://push.example.com/x';
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($endpoint, ['must_know' => true]))->assertStatus(503);

        $this->enablePush();
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($endpoint))->assertStatus(422)->assertJsonValidationErrors('topics');
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload($endpoint, ['topics' => ['bogus']]))->assertStatus(422);
        $this->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload('http://insecure.example.com/x', ['must_know' => true]))->assertStatus(422);
        $this->postJson(self::SITE.'/api/push/subscribe', ['endpoint' => $endpoint, 'must_know' => true])->assertStatus(422)->assertJsonValidationErrors('keys');
        $this->assertSame(0, PushSubscription::query()->count());
    }

    public function test_logged_in_member_subscription_is_linked_to_the_user(): void
    {
        $this->enablePush();
        $user = User::factory()->create();

        $this->actingAs($user)->postJson(self::SITE.'/api/push/subscribe', $this->subscribePayload('https://push.example.com/member', ['bedtime_stories' => true]))->assertCreated();
        $this->assertSame($user->id, PushSubscription::query()->value('user_id'));
    }

    public function test_admin_news_api_accepts_is_must_know_and_defaults_to_false(): void
    {
        $plain = $this->postJson(self::NEWS_API.'/articles', $this->articlePayload(), $this->key())->assertCreated()->assertJsonPath('article.is_must_know', false);
        $this->assertFalse(Article::query()->find($plain->json('article.id'))->is_must_know);

        $big = $this->postJson(self::NEWS_API.'/articles', $this->articlePayload(['title' => 'Gempa besar guncang wilayah timur Indonesia', 'is_must_know' => true]), $this->key())
            ->assertCreated()->assertJsonPath('article.is_must_know', true);
        $this->assertTrue(Article::query()->find($big->json('article.id'))->is_must_know);

        $this->postJson(self::NEWS_API.'/articles', $this->articlePayload(['title' => 'Judul lain untuk uji validasi', 'is_must_know' => 'maybe']), $this->key())->assertStatus(422);

        $this->patchJson(self::NEWS_API.'/articles/'.$plain->json('article.id'), ['is_must_know' => true], $this->key())->assertOk()->assertJsonPath('article.is_must_know', true);

        $list = $this->getJson(self::NEWS_API.'/articles', $this->key())->assertOk()->json('articles');
        $this->assertTrue(collect($list)->every(fn ($a) => array_key_exists('is_must_know', $a)));
    }

    public function test_article_recipients_match_must_know_all_topics_and_topics_without_duplicates(): void
    {
        $mustKnowOnly = $this->sub('mk', ['must_know' => true]);
        $all = $this->sub('all', ['all_topics' => true, 'must_know' => true]);
        $tech = $this->sub('tech', ['topics' => ['teknologi', 'saham'], 'must_know' => true]);
        $saham = $this->sub('saham', ['topics' => ['saham']]);
        $this->sub('bed', ['bedtime_stories' => true]);

        $ids = fn (array $subs): array => collect($subs)->pluck('id')->sort()->values()->all();

        $this->assertSame($ids([$all, $tech]), $ids(WebPush::recipientsForArticle($this->article('teknologi', false))));
        $this->assertSame($ids([$mustKnowOnly, $all, $tech]), $ids(WebPush::recipientsForArticle($this->article('teknologi', true))));
        $this->assertSame($ids([$mustKnowOnly, $all, $tech]), $ids(WebPush::recipientsForArticle($this->article('musibah', true))));
        $this->assertSame($ids([$all, $tech, $saham]), $ids(WebPush::recipientsForArticle($this->article('saham', false))));
        $this->assertSame([$all->id], $ids(WebPush::recipientsForArticle($this->article('musibah', false))));

        $this->assertSame(['bed'], collect(WebPush::recipientsForBedtime())->map(fn ($s) => basename($s->endpoint))->all());
    }

    public function test_publishing_an_article_sends_once_to_each_matching_subscription_and_prunes_gone_ones(): void
    {
        $this->enablePush();
        $this->fakePushService(['gone' => 410, 'missing' => 404, 'flaky' => 500]);
        $this->sub('all', ['all_topics' => true, 'must_know' => true, 'topics' => ['teknologi']]);
        $this->sub('tech', ['topics' => ['teknologi']]);
        $this->sub('gone', ['all_topics' => true]);
        $this->sub('missing', ['must_know' => true]);
        $this->sub('flaky', ['topics' => ['teknologi']]);
        $this->sub('saham', ['topics' => ['saham']]);
        $this->sub('bed', ['bedtime_stories' => true]);

        // QUEUE_CONNECTION is sync in tests; the job claims the article so a second dispatch sends nothing.
        config(['webpush.queue_connection' => 'sync']);
        $res = $this->postJson(self::NEWS_API.'/articles', $this->articlePayload(['is_must_know' => true]), $this->key())->assertCreated();
        $article = Article::query()->find($res->json('article.id'));

        $names = collect($this->delivered)->map(fn ($e) => basename($e))->sort()->values()->all();
        $this->assertSame(['all', 'flaky', 'gone', 'missing', 'tech'], $names);
        $this->assertNotNull($article->push_notified_at);
        $this->assertFalse(PushSubscription::query()->whereIn('endpoint', ['https://push.example.com/gone', 'https://push.example.com/missing'])->exists());
        $this->assertTrue(PushSubscription::query()->where('endpoint', 'https://push.example.com/flaky')->exists());
        $this->assertNotNull(PushSubscription::query()->where('endpoint', 'https://push.example.com/tech')->value('last_notified_at'));
        $this->assertNull(PushSubscription::query()->where('endpoint', 'https://push.example.com/flaky')->value('last_notified_at'));

        $this->delivered = [];
        dispatch_sync(SendWebPushNotification::forArticle($article));
        $article->update(['title' => 'Judul diperbarui setelah terbit']);
        $this->assertSame([], $this->delivered);
    }

    public function test_drafts_and_future_articles_wait_until_visible(): void
    {
        $this->enablePush();
        Queue::fake();

        $draft = $this->article('teknologi', false, ['status' => 'draft', 'published_at' => null]);
        $this->article('teknologi', false, ['published_at' => now()->addHour()]);
        $this->article('teknologi', false, ['published_at' => now()->subDays(3)]);
        Queue::assertNothingPushed();

        $draft->update(['status' => 'published', 'published_at' => now()]);
        Queue::assertPushed(SendWebPushNotification::class, fn ($job) => $job->kind === 'news' && $job->itemId === $draft->id && $job->queue === 'push' && $job->connection === 'database');
        Queue::assertPushed(SendWebPushNotification::class, 1);
    }

    public function test_bedtime_story_notifies_only_bedtime_subscribers(): void
    {
        $this->enablePush();
        $this->fakePushService();
        config(['webpush.queue_connection' => 'sync']);
        $this->sub('bed', ['bedtime_stories' => true]);
        $this->sub('bed-and-news', ['bedtime_stories' => true, 'all_topics' => true]);
        $this->sub('news', ['all_topics' => true, 'must_know' => true]);

        $this->postJson(self::BEDTIME_API, [
            'title' => 'Si Kancil dan Buaya', 'author' => 'Cerita Rakyat', 'language' => 'id',
            'body' => str_repeat('Pada suatu hari Kancil ingin menyeberang sungai. ', 10), 'status' => 'published',
        ], $this->key())->assertCreated();

        $this->assertSame(['bed', 'bed-and-news'], collect($this->delivered)->map(fn ($e) => basename($e))->sort()->values()->all());
        $this->assertNotNull(BedtimeStory::query()->where('slug', 'si-kancil-dan-buaya')->value('push_notified_at'));
    }

    public function test_scheduled_bedtime_story_is_picked_up_by_the_minute_sweep(): void
    {
        $this->enablePush();
        Queue::fake();

        $story = BedtimeStory::query()->create([
            'title' => 'Dongeng terjadwal', 'slug' => 'dongeng-terjadwal', 'author' => 'Penulis', 'language' => 'id',
            'body' => 'Isi dongeng.', 'status' => 'published', 'published_at' => now()->addMinutes(30),
        ]);
        Queue::assertNothingPushed();

        $this->travel(31)->minutes();
        $this->artisan('schedule:run')->assertSuccessful();
        Queue::assertPushed(SendWebPushNotification::class, fn ($job) => $job->kind === 'bedtime' && $job->itemId === $story->id);
    }

    public function test_sending_is_skipped_quietly_without_vapid_keys(): void
    {
        Queue::fake();
        $this->sub('all', ['all_topics' => true, 'bedtime_stories' => true]);

        $article = $this->article('teknologi', true);
        Queue::assertNothingPushed();

        dispatch_sync(SendWebPushNotification::forArticle($article));
        $this->assertNull($article->fresh()->push_notified_at);
        $this->assertSame(['sent' => 0, 'failed' => 0, 'removed' => 0], WebPush::send(PushSubscription::query()->get(), ['title' => 'x']));
        $this->artisan('schedule:run')->assertSuccessful();
    }

    public function test_bell_and_prompt_render_on_berita_and_bedtime_pages(): void
    {
        $a = $this->article('teknologi', false, ['slug' => 'artikel-notif-uji', 'body' => "Paragraf pertama.\n\nParagraf kedua."]);

        $list = $this->get(self::SITE.'/berita')->assertOk()->getContent();
        $this->assertStringContainsString('class="clay-pill jd-push-bell" data-push-open data-push-context="berita"', $list);
        $this->assertStringContainsString('/a/js/jd-push.js?v=', $list);
        $this->assertStringContainsString('/a/css/jd-push.css?v=', $list);
        $this->assertSame(1, substr_count($list, 'js/jd-push.js'));

        $this->get(self::SITE.'/berita/teknologi')->assertOk()->assertSee('jd-push-bell', false);

        $html = $this->get(self::SITE.'/berita/teknologi/'.$a->slug)->assertOk()
            ->assertSee('Suka bacaan ini? Aktifkan notifikasi berita atau dongeng malam.')
            ->assertSee('Atur Notifikasi')
            ->assertSee('Notifikasi aktif')
            ->assertSee('Kelola')
            ->getContent();
        $this->assertGreaterThan(strpos($html, 'data-jd-share'), strpos($html, 'data-push-cta'));
        $this->assertLessThan(strpos($html, 'aria-labelledby="sumber-h"'), strpos($html, 'data-push-cta'));

        $this->get(self::SITE.'/bed-time-stories')->assertOk()->assertSee('data-push-open data-push-context="bedtime"', false);
        $story = $this->get(self::SITE.'/bed-time-stories/the-lion-and-the-mouse')->assertOk()->assertSee('data-push-cta', false)->getContent();
        $this->assertGreaterThan(strpos($story, 'data-jd-share'), strpos($story, 'data-push-cta'));
    }

    public function test_account_page_has_a_manage_notifications_row(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(self::SITE.'/akun')->assertOk()
            ->assertSee('data-push-row', false)
            ->assertSee('data-push-open data-push-context="akun"', false);
    }

    public function test_notifikasi_page_is_public_and_loads_the_settings_sheet(): void
    {
        $html = $this->get(self::SITE.'/notifikasi')->assertOk()
            ->assertSee('Atur notifikasi')
            ->assertSee('Notifikasi jam 21.00–07.00 (jam HP kamu) masuk tanpa suara.')
            ->assertSee('data-push-open data-push-context="berita"', false)
            ->assertSee('/a/js/jd-push.js?v=', false)
            ->assertSee("register('/sw.js?v=6'", false)
            ->getContent();
        $this->assertSame(1, substr_count($html, 'js/jd-push.js'));
    }

    public function test_payloads_use_kind_and_unique_tags(): void
    {
        $article = $this->article('teknologi', false);
        $news = WebPush::articlePayload($article);
        $this->assertSame('berita', $news['kind']);
        $this->assertSame('jd-berita-'.$article->id, $news['tag']);
        $this->assertSame($article->url(), $news['url']);
        $this->assertSame($article->title, $news['body']);

        $story = BedtimeStory::query()->create([
            'title' => 'Dongeng uji grouping', 'slug' => 'dongeng-uji-grouping', 'author' => 'Penulis', 'language' => 'id',
            'body' => 'Isi dongeng.', 'status' => 'published', 'published_at' => now()->subMinute(),
        ]);
        $bed = WebPush::bedtimePayload($story);
        $this->assertSame('dongeng', $bed['kind']);
        $this->assertSame('jd-dongeng-'.$story->id, $bed['tag']);
        $this->assertSame($story->url(), $bed['url']);
        $this->assertSame($story->title, $bed['body']);
    }

    public function test_service_worker_handles_push_and_click_and_ui_never_auto_prompts(): void
    {
        $this->get(self::SITE.'/sw.js')->assertOk()->assertHeader('Content-Type', 'application/javascript; charset=utf-8');
        $sw = (string) file_get_contents(resource_path('pwa/sw.js'));
        $this->assertStringContainsString("addEventListener('push'", $sw);
        $this->assertStringContainsString('showNotification', $sw);
        $this->assertStringContainsString("addEventListener('notificationclick'", $sw);
        $this->assertStringContainsString('openWindow', $sw);
        $this->assertStringContainsString('function isQuietHour', $sw);
        $this->assertStringContainsString('options.silent = true', $sw);
        $this->assertStringContainsString('options.vibrate = []', $sw);
        $this->assertStringContainsString('renotify: quiet ? false : !!data.tag', $sw);
        $this->assertStringContainsString('Masuk tanpa suara (jam tenang 21.00–07.00, jam HP kamu)', $sw);
        $this->assertStringContainsString("action: 'settings'", $sw);
        $this->assertStringContainsString("title: 'Atur topik'", $sw);
        $this->assertStringContainsString("action: 'unsubscribe'", $sw);
        $this->assertStringContainsString("title: 'Berhenti'", $sw);
        $this->assertStringContainsString("'/api/push/unsubscribe'", $sw);
        $this->assertStringContainsString("function unsubscribeFromNotification", $sw);
        $this->assertStringContainsString('Notifikasi Jadidaring dimatikan', $sw);
        $this->assertStringContainsString('Mau nyalakan lagi? Tap di sini.', $sw);
        $this->assertStringContainsString('function shownFromPayload', $sw);
        $this->assertStringContainsString('function fallbackShowOptions', $sw);
        $this->assertStringContainsString('function showPushNotification', $sw);
        $this->assertStringNotContainsString('berita baru dari Jadidaring', $sw);
        $this->assertStringNotContainsString('function leftoverNotifications', $sw);
        $this->assertStringNotContainsString('function summaryCopy', $sw);
        $this->assertStringContainsString("SETTINGS_URL = '/notifikasi'", $sw);

        $js = (string) file_get_contents(public_path('js/jd-push.js'));
        $this->assertStringContainsString('role="dialog" aria-modal="true"', $js);
        $this->assertStringContainsString('Notifikasi jam 21.00–07.00 (jam HP kamu) masuk tanpa suara.', $js);
        $this->assertStringContainsString('Tambah ke Layar Utama (Add to Home Screen)', $js);
        $this->assertStringContainsString("matchMedia('(display-mode: standalone)')", $js);
        // requestPermission only inside save() (the button click), never at load.
        $this->assertSame(1, substr_count($js, 'requestPermission('));
        $this->assertGreaterThan(strpos($js, 'function save()'), strpos($js, 'requestPermission('));

        $this->get(self::SITE.'/site.webmanifest')->assertOk()->assertJson(['display' => 'standalone']);
    }

    public function test_push_test_command_dry_runs_and_sends_only_to_admin_linked_subscriptions(): void
    {
        $this->enablePush();
        $this->fakePushService(['gone' => 410]);
        $admin = User::factory()->create(['role' => 'admin']);
        $reader = $this->sub('reader', ['all_topics' => true]);
        $this->sub('mine', ['user_id' => $admin->id]);
        $this->sub('gone', ['user_id' => $admin->id]);

        $this->artisan('push:test')->expectsOutputToContain('dry run: nothing sent')->assertSuccessful();
        $this->assertSame([], $this->delivered);

        $this->artisan('push:test --send')->expectsOutputToContain('status=201 ok')->expectsOutputToContain('expired, deleted')->assertSuccessful();
        $this->assertCount(2, $this->delivered);
        $this->assertNotContains('https://push.example.com/reader', $this->delivered);
        $this->assertSame(2, PushSubscription::query()->count());
        $this->assertNotNull($reader->fresh());
    }

    public function test_push_test_payload_uses_a_unique_tag_per_send(): void
    {
        $tags = [];
        for ($i = 0; $i < 20; $i++) {
            $p = \App\Console\Commands\PushTest::payload();
            $this->assertStringStartsWith('jd-berita-test-', $p['tag']);
            $tags[] = $p['tag'];
        }
        $this->assertCount(20, array_unique($tags));
        $this->assertSame('berita', \App\Console\Commands\PushTest::payload()['kind']);
    }

    public function test_push_test_command_recent_fallback_refuses_when_more_than_three(): void
    {
        $this->enablePush();
        $this->fakePushService();
        foreach (['a', 'b', 'c', 'd'] as $n) {
            $this->sub($n, []);
        }

        $this->artisan('push:test --send --recent-hours=2')->assertFailed();
        $this->assertSame([], $this->delivered);

        PushSubscription::query()->whereIn('endpoint', ['https://push.example.com/a', 'https://push.example.com/b'])->update(['created_at' => now()->subDay()]);
        $this->artisan('push:test --send --recent-hours=2')->assertSuccessful();
        $this->assertCount(2, $this->delivered);
        $this->artisan('push:test --send')->assertFailed();
    }

    public function test_push_diag_lists_prefs_and_article_claim_times_without_secrets(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->sub('mine', [
            'user_id' => $admin->id,
            'must_know' => true,
            'all_topics' => true,
            'topics' => null,
            'bedtime_stories' => true,
            'last_notified_at' => now()->subHour(),
        ]);
        $sent = $this->article('teknologi', true, ['slug' => 'jensen-uji-diag', 'title' => 'Jensen uji diag', 'published_at' => now()->subMinutes(40)]);
        $sent->forceFill(['push_notified_at' => now()->subMinutes(38)])->saveQuietly();
        $pending = $this->article('indonesia', false, ['slug' => 'sampah-uji-diag', 'title' => 'Sampah uji diag', 'published_at' => now()->subMinutes(10)]);
        $this->enablePush();

        \Illuminate\Support\Facades\Artisan::call('push:diag');
        $out = \Illuminate\Support\Facades\Artisan::output();
        $this->assertStringContainsString('prefs=must_know/all_topics/topics=[]/bedtime', $out);
        $this->assertStringContainsString('topic=teknologi must_know=1', $out);
        $this->assertStringContainsString('topic=indonesia must_know=0', $out);
        $this->assertStringContainsString('title=Jensen uji diag', $out);
        $this->assertStringContainsString('title=Sampah uji diag', $out);
        $this->assertStringContainsString('push_notified=null', $out);
        $this->assertStringContainsString('enabled_topic_slugs=', $out);
        $this->assertStringNotContainsString('https://push.example.com/mine', $out);
        $this->assertStringNotContainsString((string) config('webpush.private_key'), $out);

        $this->assertNotNull($sent->push_notified_at);
        $this->assertNull($pending->fresh()->push_notified_at);
        $this->artisan('push:diag --hours=99')->assertFailed();
    }
}
