<?php

use App\Http\Controllers\ArticlePollController;
use App\Http\Controllers\BedtimeStoryController;
use App\Http\Controllers\ClayController;
use App\Http\Controllers\CommunityController;
use App\Http\Controllers\CurhatanController;
use App\Http\Controllers\FeedController;
use App\Http\Controllers\FollowController;
use App\Http\Controllers\Member\AuthController;
use App\Http\Controllers\Member\PasswordResetController;
use App\Http\Controllers\Member\SocialController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NewsImageController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PushSubscriptionController;
use App\Http\Controllers\TenantController;
use App\Http\Middleware\OptionalSession;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Route;
use Illuminate\View\Middleware\ShareErrorsFromSession;

// Public, anonymous-cacheable pages: no session or cookies unless the visitor already has a session cookie.
$guestCache = [StartSession::class, ShareErrorsFromSession::class, PreventRequestForgery::class];
$cached = static fn (Illuminate\Routing\Route $r) => $r->withoutMiddleware($guestCache)->middleware([OptionalSession::class, 'public.cache']);

// Canonical public host (bare domain). Static paths are registered before
// the legacy /{tenant} client-site group, so they always win.
$cached(Route::get('/', [ClayController::class, 'home'])->name('clay.home'));
$cached(Route::get('/notifikasi', [ClayController::class, 'notifications'])->name('clay.notifikasi'));
$cached(Route::get('/berita/rss.xml', [FeedController::class, 'rss'])->name('clay.rss'));
$cached(Route::get('/berita', [NewsController::class, 'index'])->name('clay.berita'));
$cached(Route::get('/berita/{topik}', [NewsController::class, 'topic'])->name('clay.berita.topik'));
$cached(Route::get('/berita/{topik}/{slug}', [NewsController::class, 'show'])->name('clay.berita.artikel'));
Route::get('/berita/{topik}/{slug}/komentar', [NewsController::class, 'comments'])->name('clay.berita.komentar');
Route::post('/berita/{topik}/{slug}/komentar', [NewsController::class, 'postComment'])->middleware('auth')->name('clay.berita.komentar.post');
Route::get('/bedtime-stories/{id}-{width}.webp', [BedtimeStoryController::class, 'image'])->whereNumber(['id', 'width'])->withoutMiddleware($guestCache)->name('clay.bedtime.image');
$cached(Route::get('/bed-time-stories', [BedtimeStoryController::class, 'index'])->name('clay.bedtime'));
$cached(Route::get('/bed-time-stories/{slug}', [BedtimeStoryController::class, 'show'])->name('clay.bedtime.show'));
$cached(Route::get('/id/dongeng', [BedtimeStoryController::class, 'indexId'])->name('clay.bedtime.id'));
$cached(Route::get('/id/dongeng/{slug}', [BedtimeStoryController::class, 'showId'])->where('slug', '[a-z0-9]+(?:-[a-z0-9]+)*')->name('clay.bedtime.id.show'));
$cached(Route::get('/game', [ClayController::class, 'game'])->name('clay.game'));
$cached(Route::get('/komunitas', [CommunityController::class, 'index'])->name('clay.komunitas'));
Route::get('/komunitas/prompt-spec.txt', fn () => response(file_get_contents(resource_path('static/prompt-spec.txt')), 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=300']));
Route::get('/komunitas/buat', [CommunityController::class, 'prompt'])->name('community.prompt');
Route::get('/u/{username}/pengikut', [FollowController::class, 'followers'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:90,1')->name('community.followers');
Route::get('/u/{username}/mengikuti', [FollowController::class, 'following'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:90,1')->name('community.following');
Route::get('/u/{username}/curhatan', [CurhatanController::class, 'profileMore'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:90,1')->name('curhatan.profile.more');
Route::get('/u/{username}/curhatan/{post}', [CurhatanController::class, 'show'])->where('username', '[a-z0-9_]{3,20}')->whereNumber('post')->middleware('throttle:90,1')->name('curhatan.show');
// Post images: no new session for guests (OptionalSession), so public images stay cacheable; visibility is checked per request.
Route::get('/curhatan/{post}/gambar', [CurhatanController::class, 'image'])->whereNumber('post')->withoutMiddleware($guestCache)->middleware(OptionalSession::class)->name('curhatan.image');
Route::get('/u/{username}', [CommunityController::class, 'show'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:90,1')->name('community.show');
$cached(Route::get('/syarat-ketentuan', [ClayController::class, 'terms'])->name('clay.terms'));
$cached(Route::get('/robots.txt', [ClayController::class, 'robots'])->name('clay.robots'));
$cached(Route::get('/llms.txt', [ClayController::class, 'llms'])->name('clay.llms'));
// ads.txt only exists once a real AdSense publisher id is configured; 404 until then.
Route::get('/ads.txt', [ClayController::class, 'adsTxt'])->withoutMiddleware($guestCache)->name('clay.adstxt');
$cached(Route::get('/sitemap.xml', [ClayController::class, 'sitemap'])->name('clay.sitemap'));

// Feeds, images, static pages and the contact form.
$cached(Route::get('/feed', [FeedController::class, 'rss']));
$cached(Route::get('/news-sitemap.xml', [FeedController::class, 'newsSitemap'])->name('clay.newssitemap'));
Route::get('/og-home.webp', [NewsImageController::class, 'home'])->withoutMiddleware($guestCache)->name('clay.home.og');
Route::get('/gambar-profil/{user}/{file}', [CommunityController::class, 'profileImage'])->whereNumber('user')->where('file', '[a-f0-9]{20}(\.webp|-c(24|32|48)\.png)')->withoutMiddleware($guestCache)->name('community.image');
Route::get('/gambar-berita/{id}-{width}.webp', [NewsImageController::class, 'show'])->whereNumber(['id', 'width'])->withoutMiddleware($guestCache)->name('clay.berita.gambar');
foreach (['tentang' => 'tentang', 'kebijakan-redaksi' => 'redaksi', 'kebijakan-privasi' => 'privasi', 'redaksi' => 'timRedaksi', 'kebijakan-koreksi' => 'koreksi'] as $path => $page) {
    $cached(Route::get('/'.$path, [PageController::class, $page])->name('clay.page.'.$page));
}
Route::get('/kontak', [PageController::class, 'contact'])->name('clay.contact');
Route::post('/kontak', [PageController::class, 'send'])->middleware('throttle:5,10')->name('clay.contact.send');

Route::get('/game/{slug}', [TenantController::class, 'showGame'])->name('clay.game.show');
Route::get('/game/{slug}/', [TenantController::class, 'showGame']);
Route::get('/game/{slug}/syarat-ketentuan', [TenantController::class, 'gameTerms'])->name('clay.game.terms');
Route::get('/game/{slug}/play', [TenantController::class, 'playGame'])->name('clay.game.play');

// Git games (docs/games-in-git.md): the old bare path /{slug}[/...] of the pre-/game era 301s to /game/{slug} (query kept).
foreach (array_filter(array_map('trim', explode(',', strtolower((string) config('singlepage.git_games'))))) as $gitGame) {
    if (preg_match('/^[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $gitGame) !== 1 || in_array($gitGame, (array) config('singlepage.hidden_games', []), true)) {
        continue;
    }

    Route::get('/'.$gitGame.'/{any?}', function (Request $request) use ($gitGame) {
        $qs = $request->getQueryString();

        return redirect('/game/'.$gitGame.($qs !== null && $qs !== '' ? '?'.$qs : ''), 301);
    })->where('any', '(?!api(/|$)).*')->withoutMiddleware($guestCache);
}

// Member auth (username + password, optional email, social login).
Route::middleware('guest')->group(function (): void {
    Route::get('/masuk', [AuthController::class, 'showLogin'])->name('member.login');
    Route::post('/masuk', [AuthController::class, 'login'])->middleware('throttle:20,1');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('member.register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::get('/lupa-password', [PasswordResetController::class, 'showForgot'])->name('member.password.request');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->middleware('throttle:5,1')->name('member.password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showReset'])->name('member.password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1')->name('member.password.update');
    Route::get('/auth/telegram/callback', [SocialController::class, 'telegram'])->name('member.telegram.callback');
    Route::get('/auth/telegram/redirect', [SocialController::class, 'telegramRedirect'])->middleware('throttle:30,1')->name('member.telegram.redirect');
    Route::get('/auth/telegram/oidc/callback', [SocialController::class, 'telegramOidcCallback'])->middleware('throttle:30,1')->name('member.telegram.oidc.callback');
    Route::get('/auth/{provider}/redirect', [SocialController::class, 'redirect'])->whereIn('provider', ['google', 'github'])->name('member.social.redirect');
    Route::get('/auth/{provider}/callback', [SocialController::class, 'callback'])->whereIn('provider', ['google', 'github'])->name('member.social.callback');
});

// Signed links from email (no login needed: the signature and pending-address hash are the proof).
Route::get('/akun/email/verifikasi/{user}/{hash}', [AuthController::class, 'verifyEmail'])->whereNumber('user')->middleware('throttle:20,1')->name('member.email.verify');
Route::get('/akun/email/lapor/{user}', [AuthController::class, 'reportEmailChange'])->whereNumber('user')->middleware('throttle:20,1')->name('member.email.report');

Route::middleware('auth')->group(function (): void {
    Route::post('/keluar', [AuthController::class, 'logout'])->name('member.logout');
    Route::get('/akun', [AuthController::class, 'account'])->name('member.account');
    Route::get('/komunitas/halamanku', [CommunityController::class, 'edit'])->name('community.edit');
    Route::post('/komunitas/halamanku/gambar', [CommunityController::class, 'uploadImage'])->middleware('throttle:profile-upload')->name('community.upload');
    Route::redirect('/komunitas/halamanku/klasik', '/komunitas/halamanku');
    Route::get('/komunitas/halamanku/widget', [CommunityController::class, 'widgetForm'])->middleware('throttle:profile-preview')->name('community.widget');
    Route::get('/komunitas/halamanku/import', [CommunityController::class, 'importForm'])->middleware('throttle:profile-preview')->name('community.import');
    Route::post('/komunitas/buat/simpan', [CommunityController::class, 'promptSave'])->middleware('throttle:profile-preview')->name('community.prompt.save');
    Route::post('/komunitas/buat/reset', [CommunityController::class, 'promptReset'])->middleware('throttle:profile-preview')->name('community.prompt.reset');
    Route::post('/komunitas/halamanku/import', [CommunityController::class, 'importSave'])->middleware('throttle:profile-save')->name('community.import.save');
    Route::post('/komunitas/halamanku/autosave', [CommunityController::class, 'autosave'])->middleware('throttle:profile-autosave')->name('community.autosave');
    Route::post('/komunitas/halamanku', [CommunityController::class, 'save'])->middleware('throttle:profile-save')->name('community.save');
    Route::post('/u/{username}/ikuti', [FollowController::class, 'follow'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:30,1')->name('community.follow');
    Route::post('/u/{username}/berhenti-mengikuti', [FollowController::class, 'unfollow'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:30,1')->name('community.unfollow');
    Route::post('/u/{username}/komentar', [CommunityController::class, 'comment'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:10,1')->name('community.comment');
    Route::post('/u/{username}/komentar/{comment}/sembunyikan', [CommunityController::class, 'hideComment'])->where('username', '[a-z0-9_]{3,20}')->whereNumber('comment')->name('community.comment.hide');
    Route::post('/u/{username}/komentar/{comment}/lapor', [CommunityController::class, 'reportComment'])->where('username', '[a-z0-9_]{3,20}')->whereNumber('comment')->middleware('throttle:20,1');
    Route::post('/u/{username}/lapor', [CommunityController::class, 'report'])->where('username', '[a-z0-9_]{3,20}')->middleware('throttle:10,1');
    Route::post('/curhatan', [CurhatanController::class, 'store'])->middleware('throttle:curhat-post')->name('curhatan.store');
    Route::post('/curhatan/{post}/hapus', [CurhatanController::class, 'destroy'])->whereNumber('post')->middleware('throttle:curhat-like')->name('curhatan.destroy');
    Route::post('/curhatan/{post}/suka', [CurhatanController::class, 'like'])->whereNumber('post')->middleware('throttle:curhat-like')->name('curhatan.like');
    Route::post('/curhatan/{post}/komentar', [CurhatanController::class, 'comment'])->whereNumber('post')->middleware('throttle:curhat-comment')->name('curhatan.comment');
    Route::post('/curhatan/{post}/lapor', [CurhatanController::class, 'report'])->whereNumber('post')->middleware('throttle:curhat-report')->name('curhatan.report');
    Route::post('/curhatan/komentar/{comment}/hapus', [CurhatanController::class, 'destroyComment'])->whereNumber('comment')->middleware('throttle:curhat-like')->name('curhatan.comment.destroy');
    Route::post('/curhatan/komentar/{comment}/lapor', [CurhatanController::class, 'reportComment'])->whereNumber('comment')->middleware('throttle:curhat-report')->name('curhatan.comment.report');
    Route::post('/komunitas/halamanku/pratinjau', [CommunityController::class, 'preview'])->middleware('throttle:profile-preview')->name('community.preview');
    Route::post('/komunitas/draft-key', [CommunityController::class, 'mintKey'])->middleware('throttle:5,60')->name('community.draftkey');
    Route::post('/komunitas/halamanku/draft/terbitkan', [CommunityController::class, 'publishDraft'])->middleware('throttle:profile-save')->name('community.draft.publish');
    Route::post('/komunitas/halamanku/draft/batal', [CommunityController::class, 'cancelDraft'])->name('community.draft.cancel');
    Route::post('/akun/nama', [AuthController::class, 'updateName'])->middleware('throttle:6,60')->name('member.account.name');
    Route::post('/akun/hapus', [AuthController::class, 'deleteAccount'])->middleware('throttle:5,60')->name('member.account.delete');
    Route::post('/akun/email', [AuthController::class, 'updateEmail'])->middleware(['throttle:email-change'])->name('member.account.email');
});

// Web Push subscriptions (JSON, session-less for guests; a member cookie only links user_id). No CSRF: nothing here
// is reachable without knowing the browser's secret push endpoint URL.
Route::prefix('/api/push')->withoutMiddleware($guestCache)->middleware(OptionalSession::class)->group(function (): void {
    Route::get('/config', [PushSubscriptionController::class, 'config'])->middleware('throttle:60,1')->name('push.config');
    Route::post('/status', [PushSubscriptionController::class, 'status'])->middleware('throttle:30,1')->name('push.status');
    Route::post('/subscribe', [PushSubscriptionController::class, 'subscribe'])->middleware('throttle:10,1')->name('push.subscribe');
    Route::post('/unsubscribe', [PushSubscriptionController::class, 'unsubscribe'])->middleware('throttle:10,1')->name('push.unsubscribe');
});

// PWA: manifest and service worker are served by Laravel so the Content-Type and cache headers are exact.
Route::get('/site.webmanifest', function () {
    return response()->json([
        'id' => '/',
        'name' => 'Jadidaring',
        'short_name' => 'Jadidaring',
        'description' => 'Game gratis online, berita terkini, dan komunitas Indonesia.',
        'lang' => 'id',
        'start_url' => '/',
        'scope' => '/',
        'display' => 'standalone',
        'background_color' => '#F7F2EC',
        'theme_color' => '#F7F2EC',
        'icons' => [
            ['src' => '/web-app-manifest-192x192.png?v=2', 'sizes' => '192x192', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ['src' => '/web-app-manifest-512x512.png?v=2', 'sizes' => '512x512', 'type' => 'image/png', 'purpose' => 'any maskable'],
            ['src' => '/images/push-badge-96.png?v=1', 'sizes' => '96x96', 'type' => 'image/png', 'purpose' => 'monochrome'],
        ],
    ], 200, ['Content-Type' => 'application/manifest+json', 'Cache-Control' => 'public, max-age=3600'], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
})->withoutMiddleware($guestCache)->name('pwa.manifest');

Route::get('/sw.js', function () {
    return response()->file(resource_path('pwa/sw.js'), [
        'Content-Type' => 'application/javascript; charset=utf-8',
        'Cache-Control' => 'no-cache, max-age=0',
        'Service-Worker-Allowed' => '/',
    ]);
})->withoutMiddleware($guestCache)->name('pwa.sw'); // stateless: never starts a session

// Article reaction poll: anonymous, device-id based (see ArticlePollController), no session/CSRF cookies.
Route::prefix('/api/poll')->withoutMiddleware($guestCache)->middleware(OptionalSession::class)->group(function (): void {
    Route::get('/{article}', [ArticlePollController::class, 'show'])->whereNumber('article')->middleware('throttle:90,1')->name('poll.show');
    Route::post('/{article}/vote', [ArticlePollController::class, 'vote'])->whereNumber('article')->middleware('throttle:20,1')->name('poll.vote');
});
