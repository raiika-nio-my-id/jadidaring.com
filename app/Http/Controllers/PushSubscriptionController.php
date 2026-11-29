<?php

namespace App\Http\Controllers;

use App\Models\PushSubscription;
use App\Services\WebPush;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Public Web Push API (/api/push/*). No CSRF session: the push endpoint URL itself is the
 * unguessable handle of a subscription. A member's session (if the cookie is present) links user_id.
 */
class PushSubscriptionController extends Controller
{
    public function config(): JsonResponse
    {
        return response()->json([
            'enabled' => WebPush::enabled(),
            'publicKey' => WebPush::publicKey(),
            'topics' => WebPush::topics(),
        ])->header('Cache-Control', 'no-store');
    }

    public function status(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => $this->endpointRules()]);
        $sub = PushSubscription::findByEndpoint($data['endpoint']);

        return response()->json($sub
            ? ['subscribed' => true, 'preferences' => $sub->preferences()]
            : ['subscribed' => false, 'preferences' => null]);
    }

    public function subscribe(Request $request): JsonResponse
    {
        if (! WebPush::enabled()) {
            return response()->json(['message' => 'Notifikasi belum tersedia.'], 503);
        }

        $data = $request->validate([
            'endpoint' => $this->endpointRules(),
            'keys' => ['required', 'array'],
            'keys.p256dh' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'keys.auth' => ['required', 'string', 'max:255', 'regex:/^[A-Za-z0-9_\-+\/=]+$/'],
            'content_encoding' => ['sometimes', 'nullable', Rule::in(['aes128gcm', 'aesgcm'])],
            'must_know' => ['sometimes', 'boolean'],
            'all_topics' => ['sometimes', 'boolean'],
            'topics' => ['sometimes', 'nullable', 'array', 'max:30'],
            'topics.*' => ['string', Rule::in(WebPush::topicSlugs())],
            'bedtime_stories' => ['sometimes', 'boolean'],
        ]);

        $prefs = [
            'must_know' => (bool) ($data['must_know'] ?? false),
            'all_topics' => (bool) ($data['all_topics'] ?? false),
            'topics' => array_values(array_unique($data['topics'] ?? [])),
            'bedtime_stories' => (bool) ($data['bedtime_stories'] ?? false),
        ];

        if (! $prefs['must_know'] && ! $prefs['all_topics'] && $prefs['topics'] === [] && ! $prefs['bedtime_stories']) {
            return response()->json(['message' => 'Pilih minimal satu jenis notifikasi.', 'errors' => ['topics' => ['Pilih minimal satu.']]], 422);
        }

        if ($prefs['all_topics']) {
            $prefs['topics'] = [];
        }

        $hash = PushSubscription::hashEndpoint($data['endpoint']);
        $existing = PushSubscription::query()->where('endpoint_hash', $hash)->first();
        $sub = PushSubscription::query()->updateOrCreate(['endpoint_hash' => $hash], [
            'endpoint' => $data['endpoint'],
            'public_key' => $data['keys']['p256dh'],
            'auth_token' => $data['keys']['auth'],
            'content_encoding' => $data['content_encoding'] ?? 'aes128gcm',
            'user_id' => $request->user()?->id ?? $existing?->user_id,
            'must_know' => $prefs['must_know'],
            'all_topics' => $prefs['all_topics'],
            'topics' => $prefs['topics'] === [] ? null : $prefs['topics'],
            'bedtime_stories' => $prefs['bedtime_stories'],
        ]);

        return response()->json(['subscribed' => true, 'preferences' => $sub->preferences()], $existing ? 200 : 201);
    }

    public function unsubscribe(Request $request): JsonResponse
    {
        $data = $request->validate(['endpoint' => $this->endpointRules()]);
        $deleted = PushSubscription::query()->where('endpoint_hash', PushSubscription::hashEndpoint($data['endpoint']))->delete();

        return response()->json(['subscribed' => false, 'deleted' => $deleted > 0]);
    }

    /** @return list<string> */
    private function endpointRules(): array
    {
        return ['required', 'string', 'max:2048', 'url:https'];
    }
}
