<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Models\ArticlePollVote;
use App\Services\ArticlePoll;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public reaction poll (/api/poll/{article}). No login, no CSRF session: a random device id from the browser
 * is hashed (one vote per device per article) and the IP is hashed for a generous per-article rate cap.
 */
class ArticlePollController extends Controller
{
    private const DAILY_PER_IP = 30;

    public function show(Request $request, int $article): JsonResponse
    {
        $model = $this->visible($article);
        $poll = $this->poll($model);
        $vote = null;
        $device = (string) $request->query('v', '');

        if (preg_match('/^[a-f0-9]{16,64}$/', $device) === 1) {
            $vote = ArticlePollVote::query()->where('article_id', $model->id)->where('voter_hash', ArticlePoll::voterHash($device))->value('option');
        }

        return $this->out($model, $poll, $vote === null ? null : (int) $vote);
    }

    public function vote(Request $request, int $article): JsonResponse
    {
        $model = $this->visible($article);
        $poll = $this->poll($model);
        $data = $request->validate([
            'option' => ['required', 'integer', 'min:0', 'max:'.(count($poll['options']) - 1)],
            'v' => ['required', 'string', 'regex:/^[a-f0-9]{16,64}$/'],
        ]);

        $voter = ArticlePoll::voterHash($data['v']);
        $existing = ArticlePollVote::query()->where('article_id', $model->id)->where('voter_hash', $voter)->value('option');

        if ($existing !== null) {
            return $this->out($model, $poll, (int) $existing);
        }

        $ip = ArticlePoll::ipHash((string) $request->ip());

        if (ArticlePollVote::query()->where('article_id', $model->id)->where('ip_hash', $ip)->where('created_at', '>=', now()->subDay())->count() >= self::DAILY_PER_IP) {
            return response()->json(['message' => 'Terlalu banyak suara dari jaringan ini. Coba lagi besok.'], 429);
        }

        try {
            ArticlePollVote::query()->create(['article_id' => $model->id, 'option' => (int) $data['option'], 'voter_hash' => $voter, 'ip_hash' => $ip]);
            $mine = (int) $data['option'];
        } catch (QueryException) {
            // double tap / race: the unique (article, device) row already exists, report that one
            $mine = (int) ArticlePollVote::query()->where('article_id', $model->id)->where('voter_hash', $voter)->value('option');
        }

        return $this->out($model, $poll, $mine);
    }

    private function visible(int $id): Article
    {
        return Article::query()->visible()->findOrFail($id);
    }

    /** @return array{q: string, options: list<string>, custom: bool} */
    private function poll(Article $a): array
    {
        return ArticlePoll::resolve($a->topic, $a->title, $a->poll_question, $a->poll_options);
    }

    /** @param array{q: string, options: list<string>, custom: bool} $poll */
    private function out(Article $a, array $poll, ?int $mine): JsonResponse
    {
        return response()->json(['question' => $poll['q'], 'options' => $poll['options'], 'mine' => $mine] + ArticlePoll::counts($a->id, count($poll['options'])))
            ->header('Cache-Control', 'no-store');
    }
}
