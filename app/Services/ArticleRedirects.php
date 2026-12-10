<?php

namespace App\Services;

use App\Models\Article;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Article-to-article 301 redirects ("story developed: publish a new article, send the old URL to it").
 *
 * An article with redirect_to_article_id set is hidden (see Article::scopeVisible), so it drops out of listings,
 * feeds and sitemaps, but its URL answers 301. Only the direct pointer is stored; the final destination is resolved
 * when a request comes in, so a chain A→B→C always ends in one 301 straight to C, and undoing B→C sends A→B again.
 */
class ArticleRedirects
{
    private const MAX_HOPS = 10;

    /**
     * Point $old at $target. Throws ValidationException (422) for self, circular and non-live targets.
     */
    public static function set(Article $old, Article $target): Article
    {
        if ($old->id === $target->id) {
            throw ValidationException::withMessages(['target_id' => 'An article cannot redirect to itself.']);
        }

        if (self::chainContains($target, $old->id)) {
            throw ValidationException::withMessages(['target_id' => "Circular redirect: article #{$target->id} already redirects (directly or through other articles) to article #{$old->id}."]);
        }

        if ($target->redirect_to_article_id !== null) {
            $final = self::final($target);
            $hint = $final instanceof Article ? " Use article #{$final->id} instead." : '';

            throw ValidationException::withMessages(['target_id' => "Article #{$target->id} is itself redirected to another article.{$hint}"]);
        }

        if (! $target->isLive()) {
            throw ValidationException::withMessages(['target_id' => "Target article #{$target->id} is not live (status '{$target->status}'). Only a published article can be a redirect destination."]);
        }

        DB::transaction(function () use ($old, $target): void {
            $old->forceFill(['redirect_to_article_id' => $target->id, 'redirected_at' => now()]);

            // Hide it, remembering that the redirect did so (re-targeting keeps the flag).
            if ($old->status === 'published') {
                $old->forceFill(['status' => 'hidden', 'redirect_hid' => true]);
            }

            $old->save();
        });

        NewsCache::bump();

        return $old->fresh();
    }

    /**
     * Remove the redirect. The old article is shown again only when this redirect hid it.
     */
    public static function clear(Article $old): Article
    {
        DB::transaction(function () use ($old): void {
            if ($old->redirect_hid) {
                $old->status = 'published';
            }

            $old->forceFill(['redirect_to_article_id' => null, 'redirect_hid' => false, 'redirected_at' => null])->save();
        });

        NewsCache::bump();

        return $old->fresh();
    }

    /**
     * The live article a request for $article's URL should end at: follows redirect pointers to the last article.
     * Null for no redirect, a loop, a broken link, or a final article that is not live.
     */
    public static function final(Article $article): ?Article
    {
        $seen = [$article->id => true];
        $current = $article;

        while ($current->redirect_to_article_id !== null) {
            $id = (int) $current->redirect_to_article_id;

            if (isset($seen[$id]) || count($seen) > self::MAX_HOPS) {
                return null;
            }

            $seen[$id] = true;
            $current = Article::query()->find($id);

            if (! $current instanceof Article) {
                return null;
            }
        }

        return $current->id !== $article->id && $current->isLive() ? $current : null;
    }

    /**
     * Where a public URL slug that is not a live article should be sent: the article's own redirect, or the
     * article an old slug-fix row points to (followed on if that article was redirected in turn).
     */
    public static function targetForSlug(string $slug): ?Article
    {
        $article = Article::query()->where('slug', $slug)->first();

        if ($article instanceof Article && $article->redirect_to_article_id !== null) {
            return self::final($article);
        }

        $id = DB::table('article_slug_redirects')->where('old_slug', $slug)->value('article_id');
        $held = $id ? Article::query()->find($id) : null;

        if (! $held instanceof Article) {
            return null;
        }

        return $held->isLive() ? $held : self::final($held);
    }

    private static function chainContains(Article $start, int $id): bool
    {
        $seen = [];
        $current = $start;

        while ($current->redirect_to_article_id !== null && count($seen) <= self::MAX_HOPS) {
            $next = (int) $current->redirect_to_article_id;

            if ($next === $id) {
                return true;
            }

            if (isset($seen[$next])) {
                return false;
            }

            $seen[$next] = true;
            $current = Article::query()->find($next);

            if (! $current instanceof Article) {
                return false;
            }
        }

        return false;
    }
}
