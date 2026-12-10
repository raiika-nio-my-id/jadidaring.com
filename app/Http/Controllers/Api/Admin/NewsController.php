<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\ArticleComment;
use App\Models\ArticlePollVote;
use App\Models\NewsTopic;
use App\Services\ArticleMeter;
use App\Services\ArticlePoll;
use App\Services\ArticleRedirects;
use App\Services\GameHub;
use App\Services\NewsArticleCreator;
use App\Services\NewsCache;
use App\Services\NewsImage;
use App\Services\NewsSlug;
use App\Services\NewsSources;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Secret-authenticated bot API (X-Admin-Api-Key = ADMIN_API_SECRET, env only).
 */
class NewsController extends Controller
{
    public function topics(): JsonResponse
    {
        return response()->json(['topics' => NewsTopic::query()->orderBy('slug')->get()]);
    }

    public function updateTopic(Request $request, string $slug): JsonResponse
    {
        $topic = NewsTopic::query()->find($slug);

        if (! $topic instanceof NewsTopic) {
            return response()->json(['message' => 'Topic not found.'], 404);
        }

        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'min_sources' => ['sometimes', 'integer', 'min:1', 'max:10'],
        ]);

        $topic->update($data);
        NewsCache::bump();

        return response()->json(['topic' => $topic->fresh()]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate(NewsArticleCreator::rules() + [
            'image_url' => ['nullable', 'url:https', 'max:500'],
            'image' => ['sometimes', 'array'],
            'image.url' => ['required_with:image', 'url:https', 'max:500'],
            'image.alt' => ['required_with:image', 'string', 'min:5', 'max:200'],
            'image.credit' => ['required_with:image', 'string', 'min:2', 'max:200'],
            'image.source_url' => ['required_with:image', 'url:https', 'max:500'],
            'image.license' => ['required_with:image', 'string', 'min:2', 'max:100'],
        ]);

        try {
            $article = NewsArticleCreator::create($data);
        } catch (ValidationException $e) {
            $errors = $e->errors();
            $message = (string) (collect($errors)->flatten()->first() ?? $e->getMessage());

            // keep the old response shapes: sources errors carry "errors", publish problems only "message"
            return response()->json(isset($errors['sources']) ? ['message' => $message, 'errors' => ['sources' => $errors['sources']]] : ['message' => $message], 422);
        }

        $extra = [];

        if (isset($data['image'])) {
            try {
                NewsImage::storePhoto($article, NewsImage::download($data['image']['url']), Arr::only($data['image'], ['alt', 'credit', 'source_url', 'license']));
                NewsCache::bump();
            } catch (\InvalidArgumentException $e) {
                $extra['image_error'] = $e->getMessage();
            }
        }

        return response()->json(['article' => $this->present($article->fresh())] + self::formatWarnings($data['body']) + $extra, 201);
    }

    public function update(Request $request, int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $data = $request->validate([
            'title' => ['sometimes', 'string', 'min:10', 'max:200'],
            'summary' => ['sometimes', 'string', 'min:20', 'max:400'],
            'body' => ['sometimes', 'string', 'min:200', 'max:60000'],
            'image_url' => ['sometimes', 'nullable', 'url:https', 'max:500'],
            'status' => ['sometimes', Rule::in(Article::STATUSES)],
            'sources' => ['sometimes', 'array', 'min:2', 'max:10'],
            'is_must_know' => ['sometimes', 'boolean'],
            // Search-snippet text (null = use the summary). FAQ: visible Q&A block + FAQPage JSON-LD (null/[] = none).
            'meta_description' => ['sometimes', 'nullable', 'string', 'min:50', 'max:155'],
            'faq' => ['sometimes', 'nullable', 'array', 'max:8'],
            'faq.*.q' => ['required', 'string', 'min:5', 'max:200'],
            'faq.*.a' => ['required', 'string', 'min:5', 'max:800'],
            // Discussion question + 2-4 poll options (both null = generic per-topic fallback).
            'poll_question' => ['sometimes', 'nullable', 'string', 'min:8', 'max:160'],
            'poll_options' => ['sometimes', 'nullable', 'array', 'min:2', 'max:4'],
            'poll_options.*' => ['required', 'string', 'min:1', 'max:40'],
        ] + ArticleMeter::rules());

        if (array_key_exists('poll_question', $data) || array_key_exists('poll_options', $data)) {
            $q = trim((string) ($data['poll_question'] ?? ''));
            $opts = ArticlePoll::cleanOptions($data['poll_options'] ?? null);

            if ($q === '' && $opts === []) {
                $data['poll_question'] = $data['poll_options'] = null; // back to the per-topic fallback
            } elseif ($q === '' || count($opts) < 2) {
                return response()->json(['message' => 'poll_question and poll_options (2-4) must be sent together; send both null to reset.'], 422);
            } else {
                $data['poll_question'] = $q;
                $data['poll_options'] = $opts;
            }
        }

        if (array_key_exists('meta_description', $data)) {
            $data['meta_description'] = trim((string) $data['meta_description']) ?: null;
        }

        if (array_key_exists('faq', $data)) {
            $faq = array_map(fn (array $i): array => ['q' => trim($i['q']), 'a' => trim($i['a'])], (array) $data['faq']);
            $data['faq'] = $faq === [] ? null : array_values($faq);
        }

        $data = array_merge($data, ArticleMeter::extract($data));

        $topic = NewsTopic::query()->findOrFail($model->topic);

        if (isset($data['sources'])) {
            $checked = NewsSources::normalize($data['sources'], $topic->min_sources);

            if ($checked['error'] !== null) {
                return response()->json(['message' => $checked['error'], 'errors' => ['sources' => [$checked['error']]]], 422);
            }

            $data['sources'] = $checked['sources'];
        }

        if (($data['status'] ?? null) === 'published' && $model->redirect_to_article_id !== null) {
            return response()->json(['message' => "Article #{$model->id} redirects to article #{$model->redirect_to_article_id}; DELETE /news/articles/{$model->id}/redirect first to publish it again."], 422);
        }

        if (($data['status'] ?? null) === 'published' && $model->status !== 'published') {
            if (($problem = $this->publishProblem($topic)) !== null) {
                return response()->json(['message' => $problem], 422);
            }

            $model->published_at ??= now();
        }

        $model->fill($data)->save();
        NewsCache::bump();

        return response()->json(['article' => $this->present($model->fresh())]);
    }

    /**
     * DELETE /news/articles/{id}/poll-votes[?v=<device id>]: moderation/cleanup. With v only that device's vote is removed,
     * without it every vote of the article is reset. Returns how many rows were deleted.
     */
    public function clearPollVotes(Request $request, int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $q = ArticlePollVote::query()->where('article_id', $model->id);
        $device = (string) $request->query('v', '');

        if ($device !== '') {
            $q->where('voter_hash', ArticlePoll::voterHash($device));
        }

        return response()->json(['deleted' => $q->delete()]);
    }

    /** GET /news/articles/{id}/social-posts */
    public function socialPosts(int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        return response()->json(['social_posts' => ArticlePoll::socialPosts($model->id)]);
    }

    /**
     * POST /news/articles/{id}/social-posts: REPLACES the article's "Kata netizen" posts (max 3, [] clears and hides the
     * block). Prefer {"posts":[{"url":"https://…","platform":"x","name":"…","text":"…","posted_at":"ISO8601"}]};
     * {"urls":[…]} still works. URL required; platform is inferred from the host when omitted (x, youtube, instagram,
     * tiktok, facebook, threads, reddit). Invalid ones go in "skipped". Rendered with the site comment markup plus a
     * per-item "Dari {platform} · Lihat komentar asli" link, never an official embed.
     */
    public function setSocialPosts(Request $request, int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $data = $request->validate([
            'urls' => ['sometimes', 'array', 'max:10'],
            'urls.*' => ['nullable', 'string', 'max:500'],
            // Optional richer payload: name, text excerpt and time are stored at curation and rendered as a native card.
            'posts' => ['sometimes', 'array', 'max:10'],
            'posts.*.url' => ['required', 'string', 'max:500'],
            'posts.*.platform' => ['nullable', 'string', 'max:20'],
            'posts.*.name' => ['nullable', 'string', 'max:80'],
            'posts.*.text' => ['nullable', 'string', 'max:2000'],
            'posts.*.posted_at' => ['nullable', 'date'],
        ]);

        if (! array_key_exists('urls', $data) && ! array_key_exists('posts', $data)) {
            return response()->json(['message' => 'Send "posts" or "urls".'], 422);
        }

        $skipped = ArticlePoll::syncSocialPosts($model, array_values($data['posts'] ?? $data['urls']));

        return response()->json(['social_posts' => ArticlePoll::socialPosts($model->id)] + ($skipped === [] ? [] : ['skipped' => $skipped]));
    }

    /** POST /news/articles/{id}/image: multipart `image` file or `image_url` (https), plus alt/credit/source_url/license. */
    public function setImage(Request $request, int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $data = $request->validate([
            'image' => ['nullable', 'file', 'max:12288'],
            'image_url' => ['nullable', 'url:https', 'max:500'],
            'alt' => ['required', 'string', 'min:5', 'max:200'],
            'credit' => ['required', 'string', 'min:2', 'max:200'],
            'source_url' => ['required', 'url:https', 'max:500'],
            'license' => ['required', 'string', 'min:2', 'max:100'],
        ]);

        if (! $request->hasFile('image') && empty($data['image_url'])) {
            return response()->json(['message' => 'Send an image file (field "image") or an https "image_url".', 'errors' => ['image' => ['Required.']]], 422);
        }

        try {
            $binary = $request->hasFile('image') ? (string) file_get_contents($request->file('image')->getRealPath()) : NewsImage::download($data['image_url']);
            NewsImage::storePhoto($model, $binary, Arr::only($data, ['alt', 'credit', 'source_url', 'license']));
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => ['image' => [$e->getMessage()]]], 422);
        }

        NewsCache::bump();

        return response()->json(['article' => $this->present($model->fresh())]);
    }

    /** DELETE /news/articles/{id}/image: back to the generated title card. */
    public function clearImage(int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        NewsImage::clearPhoto($model);
        NewsCache::bump();

        return response()->json(['article' => $this->present($model->fresh())]);
    }

    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status');
        $full = $request->boolean('full');
        $perPage = $this->indexPerPage($request);
        $page = max(1, (int) $request->query('page', 1));
        $columns = array_merge(
            ['id', 'topic', 'slug', 'title', 'status', 'is_must_know', 'published_at', 'created_at', 'image_path', 'meter_label', 'meter_value', 'meter_min_label', 'meter_max_label', 'meter_reason', 'meter_tone', 'redirect_to_article_id'],
            $full ? ['body', 'summary'] : [],
        );

        $paginator = Article::query()
            ->when(in_array($status, Article::STATUSES, true), fn ($q) => $q->where('status', $status))
            ->when(ctype_digit((string) $request->query('after_id', '')), fn ($q) => $q->where('id', '>', (int) $request->query('after_id')))
            ->when($request->boolean('missing_meter'), fn ($q) => $q->whereNull('meter_label'))
            ->when($this->indexSince($request), fn ($q, $since) => $q->where('published_at', '>=', $since))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate($perPage, $columns, 'page', $page);

        $items = $paginator->getCollection()->map(fn (Article $a): array => ($full ? ['body' => $a->body, 'summary' => $a->summary] : []) + [
            'id' => $a->id, 'topic' => $a->topic, 'slug' => $a->slug, 'title' => $a->title, 'status' => $a->status, 'is_must_know' => (bool) $a->is_must_know,
            'published_at' => $a->published_at?->toIso8601String(), 'created_at' => $a->created_at?->toIso8601String(),
            'has_photo' => (bool) $a->image_path,
            'has_meter' => ArticleMeter::present($a) !== null,
            'redirect_to' => $a->redirect_to_article_id,
        ]);

        return response()->json([
            'articles' => $items,
            'meta' => [
                'total' => $paginator->total(),
                'page' => $paginator->currentPage(),
                'per_page' => $paginator->perPage(),
                'last_page' => $paginator->lastPage(),
                'next_page' => $paginator->hasMorePages() ? $paginator->currentPage() + 1 : null,
            ],
        ]);
    }

    /** Default 500 matches the old hard cap so callers that do not paginate still get a large first page. */
    private function indexPerPage(Request $request): int
    {
        $raw = $request->query('per_page');
        if ($raw === null || $raw === '') {
            return 500;
        }

        return max(1, min(500, (int) $raw));
    }

    private function indexSince(Request $request): ?Carbon
    {
        $raw = $request->query('since');
        if (! is_string($raw) || $raw === '') {
            return null;
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            throw ValidationException::withMessages(['since' => 'since must be an ISO 8601 date or datetime.']);
        }
    }

    /**
     * POST /news/articles/{id}/redirect  {"target_id": 123} or {"target_slug": "..."}
     * 301 the old article's URL to another (live) article and hide the old one. Re-posting changes the target.
     */
    public function setRedirect(Request $request, int $article): JsonResponse
    {
        $old = Article::query()->find($article);

        if (! $old instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $data = $request->validate([
            'target_id' => ['required_without:target_slug', 'prohibits:target_slug', 'integer', 'min:1'],
            'target_slug' => ['required_without:target_id', 'prohibits:target_id', 'string', 'max:120'],
        ]);

        $target = isset($data['target_id'])
            ? Article::query()->find($data['target_id'])
            : Article::query()->where('slug', $data['target_slug'])->first();

        if (! $target instanceof Article) {
            return response()->json(['message' => 'Target article not found.', 'errors' => [isset($data['target_id']) ? 'target_id' : 'target_slug' => ['Target article not found.']]], 404);
        }

        $hadRedirect = $old->redirect_to_article_id !== null;

        try {
            $old = ArticleRedirects::set($old, $target);
        } catch (ValidationException $e) {
            $errors = $e->errors();

            return response()->json(['message' => (string) (collect($errors)->flatten()->first() ?? $e->getMessage()), 'errors' => $errors], 422);
        }

        return response()->json($this->presentRedirect($old, $target), $hadRedirect ? 200 : 201);
    }

    /** DELETE /news/articles/{id}/redirect: undo; the old article is shown again only if the redirect hid it. */
    public function clearRedirect(int $article): JsonResponse
    {
        $old = Article::query()->find($article);

        if (! $old instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        if ($old->redirect_to_article_id === null) {
            return response()->json(['message' => "Article #{$old->id} has no redirect."], 404);
        }

        $wasHidden = (bool) $old->redirect_hid;
        $old = ArticleRedirects::clear($old);

        return response()->json(['article' => $this->present($old), 'redirect' => null, 'restored' => $wasHidden]);
    }

    /** @return array<string, mixed> */
    private function presentRedirect(Article $old, Article $target): array
    {
        $final = ArticleRedirects::final($old);
        $host = 'https://'.GameHub::host();

        return [
            'article' => $this->present($old),
            'redirect' => [
                'from' => ['id' => $old->id, 'url' => $host.$old->url()],
                'to' => ['id' => $target->id, 'url' => $host.$target->url()],
                'final' => $final instanceof Article ? ['id' => $final->id, 'url' => $host.$final->url()] : null,
                'status' => 301,
                'hidden_by_redirect' => (bool) $old->redirect_hid,
                'redirected_at' => $old->redirected_at?->toIso8601String(),
            ],
        ];
    }

    public function destroy(int $article): JsonResponse
    {
        $model = Article::query()->find($article);

        if (! $model instanceof Article) {
            return response()->json(['message' => 'Article not found.'], 404);
        }

        $model->delete();
        NewsCache::bump();

        return response()->json(['deleted' => $article]);
    }

    public function moderateComment(Request $request, int $comment): JsonResponse
    {
        $model = ArticleComment::query()->find($comment);

        if (! $model instanceof ArticleComment) {
            return response()->json(['message' => 'Comment not found.'], 404);
        }

        $data = $request->validate(['is_hidden' => ['required', 'boolean']]);
        $model->update($data);

        return response()->json(['comment' => ['id' => $model->id, 'is_hidden' => $model->is_hidden]]);
    }

    private function publishProblem(NewsTopic $topic): ?string
    {
        return NewsArticleCreator::publishProblem($topic);
    }

    private function uniqueSlug(string $seed): string
    {
        return NewsSlug::unique($seed);
    }

    /** Soft check: published bodies should have a key-points box and at least one "## " heading. */
    private static function formatWarnings(string $body): array
    {
        $w = [];

        if (! preg_match('/^## \S/m', $body)) {
            $w[] = 'Body has no "## " section heading.';
        }

        if (! preg_match('/^Poin penting\s*\R- /mi', $body)) {
            $w[] = 'Body has no "Poin penting" key-points box.';
        }

        return $w === [] ? [] : ['warnings' => $w];
    }

    /**
     * @return array<string, mixed>
     */
    private function present(Article $article): array
    {
        return [
            'id' => $article->id, 'topic' => $article->topic, 'slug' => $article->slug,
            'status' => $article->status, 'redirect_to' => $article->redirect_to_article_id, 'is_must_know' => (bool) $article->is_must_know, 'url' => 'https://'.GameHub::host().$article->url(),
            'published_at' => $article->published_at?->toIso8601String(),
            'sources' => $article->sources,
            'meta_description' => $article->meta_description,
            'faq' => $article->faq,
            'poll' => ArticlePoll::resolve($article->topic, $article->title, $article->poll_question, $article->poll_options),
            'social_posts' => ArticlePoll::socialPosts($article->id),
            'meter' => ArticleMeter::present($article),
            'image' => NewsImage::meta($article) + ['url' => NewsImage::absolute($article->id, 1200, ($article->image_updated_at ?? $article->updated_at)?->timestamp)],
        ];
    }
}
