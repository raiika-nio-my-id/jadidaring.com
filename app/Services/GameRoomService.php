<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Events\GameRoomInput;
use App\Events\GameRoomUpdated;
use App\Exceptions\GameRoomException;
use App\Models\CompanyProfile;
use App\Models\GamePlayer;
use App\Models\GameRoom;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Throwable;

class GameRoomService
{
    /**
     * Broadcasts collected inside a transaction and sent only after commit.
     *
     * @var array<int, array{subdomain: string, code: string, version: int}>
     */
    private array $pendingBroadcasts = [];

    /**
     * @return array<string, mixed>
     */
    public function describe(Request $request, CompanyProfile $profile): array
    {
        $key = (string) config('broadcasting.connections.reverb.key');
        $prefix = 'game.'.$profile->subdomain;
        $scheme = $request->getScheme() === 'https' ? 'wss' : 'ws';
        $limits = $this->roomLimits($profile);
        // Reverb is nginx's /app prefix on the public host, not /{game}/app.
        $socketHost = TenantPath::host();
        $rust = Realtime::engine($profile->subdomain) === 'rust';

        return [
            'game' => $profile->subdomain,
            'host' => TenantPath::host(),
            'api' => '/game/'.TenantPath::segment($profile->subdomain).'/api/game',
            'database' => [
                'shared' => true,
                'isolatedBy' => 'subdomain',
            ],
            'websocket' => [
                'enabled' => $rust || $key !== '',
                'engine' => $rust ? 'rust' : 'reverb',
                'url' => $rust
                    ? $scheme.'://'.$socketHost.'/rt/app/'.Realtime::key().'?protocol=7&client=jadidaring&version=1.0&t='.Realtime::token($profile->subdomain, (int) (MembersOnlyGames::user()?->id ?? 0))
                    : ($key === '' ? null : $scheme.'://'.$socketHost.'/app/'.$key.'?protocol=7&client=jadidaring&version=1.0'),
                'key' => $rust ? Realtime::key() : ($key === '' ? null : $key),
                'channelPrefix' => $prefix,
                'lobbyChannel' => $prefix,
                'roomChannel' => $prefix.'.{code}',
                'event' => 'room.updated',
                'inputEvent' => 'room.input',
            ],
            'limits' => [
                'maxPlayers' => $limits['maxPlayers'],
                'defaultMaxPlayers' => $limits['defaultMaxPlayers'],
                'spectators' => $limits['spectators'],
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function list(CompanyProfile $profile, bool $includePrivate = false): array
    {
        $this->sweep($profile);

        $rooms = GameRoom::query()
            ->where('company_profile_id', $profile->id)
            ->when(! $includePrivate, fn ($query) => $query->where('visibility', 'public'))
            ->whereIn('status', ['waiting', 'playing'])
            ->withCount([
                'players as seated_count' => fn ($query) => $query->whereNull('left_at')->where('is_spectator', false),
                'players as spectator_count' => fn ($query) => $query->whereNull('left_at')->where('is_spectator', true),
            ])
            ->with(['players' => fn ($query) => $query->whereNull('left_at')->where('is_host', true)->with('user')])
            ->latest('updated_at')
            ->limit(30)
            ->get();

        return [
            'rooms' => $rooms->map(fn (GameRoom $room): array => [
                'code' => $room->code,
                'status' => $room->status,
                'visibility' => $room->visibility,
                'seated' => (int) $room->seated_count,
                'spectators' => (int) $room->spectator_count,
                'maxPlayers' => $room->max_players,
                'version' => $room->version,
                'updatedAt' => $room->updated_at?->toIso8601String(),
                'createdAt' => $room->created_at?->toIso8601String(),
                'hostName' => $room->players->first()?->shownName(),
            ])->all(),
        ];
    }

    private ?int $actorId = null;

    private function actorIsAdmin(): bool
    {
        return $this->actorId !== null
            && User::query()->whereKey($this->actorId)->where('role', UserRole::Admin)->exists();
    }

    /** Link players seated by the following calls to this account (null for guests). */
    public function actingAs(?int $userId): static
    {
        $this->actorId = $userId;

        return $this;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function create(CompanyProfile $profile, array $input): array
    {
        $limits = $this->roomLimits($profile);
        $data = $this->validate($input, [
            'displayName' => ['required', 'string', 'max:40'],
            'visibility' => ['sometimes', 'in:public,private'],
            'maxPlayers' => $this->maxPlayersRules($limits),
            'state' => ['sometimes', 'array'],
            'private' => ['sometimes', 'array'],
        ]);

        $this->sweep($profile);

        return $this->transaction(fn (): array => $this->openRoom($profile, $data, $limits['defaultMaxPlayers']));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function join(CompanyProfile $profile, array $input): array
    {
        $data = $this->validate($input, [
            'code' => ['required', 'string', 'max:12'],
            'displayName' => ['required', 'string', 'max:40'],
            'private' => ['sometimes', 'array'],
        ]);

        $this->sweep($profile);

        return $this->transaction(function () use ($profile, $data): array {
            $room = $this->lockRoom($profile, $this->code($data['code']));

            if ($room->status !== 'waiting') {
                throw new GameRoomException('This room is not open for new players.');
            }

            if ($this->seatedCount($room) >= $room->max_players) {
                throw new GameRoomException('This room is full.');
            }

            return $this->seat($room, $profile, $data['displayName'], false, $data['private'] ?? []);
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function match(CompanyProfile $profile, array $input): array
    {
        $limits = $this->roomLimits($profile);
        $data = $this->validate($input, [
            'displayName' => ['required', 'string', 'max:40'],
            'maxPlayers' => $this->maxPlayersRules($limits),
            'state' => ['sometimes', 'array'],
            'private' => ['sometimes', 'array'],
        ]);
        $data['visibility'] = 'public';

        $this->sweep($profile);

        return $this->transaction(function () use ($profile, $data, $limits): array {
            $room = $this->findPublicSeat($profile);

            if (! $room instanceof GameRoom) {
                return $this->openRoom($profile, $data, $limits['defaultMaxPlayers']);
            }

            return $this->seat($room, $profile, $data['displayName'], false, $data['private'] ?? []);
        });
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function watch(CompanyProfile $profile, string $code, array $input): array
    {
        $data = $this->validate($input, [
            'displayName' => ['required', 'string', 'max:40'],
        ]);

        return $this->transaction(function () use ($profile, $code, $data): array {
            $room = $this->lockRoom($profile, $this->code($code));

            if ($room->status === 'closed') {
                throw new GameRoomException('This room is closed.');
            }

            $spectators = $room->players()->whereNull('left_at')->where('is_spectator', true)->count();

            if ($spectators >= $this->roomLimits($profile)['spectators']) {
                throw new GameRoomException('This room cannot take more spectators.');
            }

            return $this->seat($room, $profile, $data['displayName'], true, []);
        });
    }

    /**
     * @return array<string, mixed>
     */
    public function show(CompanyProfile $profile, string $code, string $token, ?int $since, bool $presence = false): array
    {
        $room = $this->findRoom($profile, $this->code($code));
        $player = $this->player($room, $token);

        if ($presence && $room->status !== 'closed' && $this->presenceRules($profile) !== null) {
            $this->touchPresence($player);
        }

        if ($since !== null && $since === $room->version) {
            return [
                'unchanged' => true,
                'code' => $room->code,
                'version' => $room->version,
            ];
        }

        return $this->present($room, $player, null, $since);
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public function act(CompanyProfile $profile, string $code, string $token, array $input): array
    {
        $data = $this->validate($input, [
            'type' => ['required', 'string', 'max:64', 'regex:/^[A-Za-z0-9_.:-]+$/'],
            'payload' => ['sometimes', 'array'],
            'state' => ['sometimes', 'array'],
            'private' => ['sometimes', 'array'],
            'status' => ['sometimes', 'in:waiting,playing,closed'],
            'expectedVersion' => ['required', 'integer', 'min:0'],
        ]);

        return $this->transaction(function () use ($profile, $code, $token, $data): array {
            $room = $this->lockRoom($profile, $this->code($code));
            $player = $this->player($room, $token);

            if ($room->status === 'closed') {
                throw new GameRoomException('This room is closed.');
            }

            if ((int) $data['expectedVersion'] !== $room->version) {
                throw new GameRoomException('The room changed. Refresh and try again.');
            }

            if (array_key_exists('state', $data)) {
                $this->assertDocument($data['state'], 'state', (int) config('games.state_max_bytes'));
                $room->state = $data['state'];
            }

            if (array_key_exists('private', $data)) {
                $this->assertDocument($data['private'], 'private', (int) config('games.private_max_bytes'));
                $player->private_state = $data['private'];
                $player->save();
            }

            if (array_key_exists('status', $data)) {
                $room->status = $data['status'];
            }

            $payload = $data['payload'] ?? [];
            $this->assertDocument($payload, 'payload', (int) config('games.payload_max_bytes'));
            $this->record($room, $profile, $player, $data['type'], $payload);

            return $this->present($room->refresh(), $player->refresh());
        });
    }

    /**
     * Fan out ephemeral input on the room channel. Does not write the room or its version.
     *
     * @param  array<string, mixed>  $input
     * @return array{ok: true, id: string, at: string}
     */
    public function input(CompanyProfile $profile, string $code, string $token, array $input): array
    {
        $data = $this->validate($input, [
            'direction' => ['sometimes', 'nullable', 'string', 'max:32'],
            'key' => ['sometimes', 'nullable', 'string', 'max:64'],
            'payload' => ['sometimes', 'array'],
        ]);

        $relay = [];

        foreach (['direction', 'key'] as $field) {
            $candidate = $data[$field] ?? null;

            if (! is_string($candidate)) {
                continue;
            }

            $value = trim($candidate);

            if ($value !== '') {
                $relay[$field] = $value;
            }
        }

        if (array_key_exists('payload', $data)) {
            $relay['payload'] = $data['payload'];
        }

        if ($relay === []) {
            throw new GameRoomException('Input is required.', 422);
        }

        $this->assertDocument($relay, 'input', (int) config('games.input_max_bytes'));

        $room = $this->findRoom($profile, $this->code($code));
        $player = $this->player($room, $token);

        if ($room->status === 'closed') {
            throw new GameRoomException('This room is closed.');
        }

        $id = (string) Str::uuid();
        $at = now()->toIso8601String();

        broadcast(new GameRoomInput(
            $profile->subdomain,
            $room->code,
            (int) $player->id,
            $player->shownName(),
            $relay,
            $id,
            $at,
        ));

        return [
            'ok' => true,
            'id' => $id,
            'at' => $at,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function leave(CompanyProfile $profile, string $code, string $token): array
    {
        return $this->transaction(function () use ($profile, $code, $token): array {
            $room = $this->lockRoom($profile, $this->code($code));
            $player = $this->player($room, $token);
            $player->forceFill([
                'left_at' => now(),
                'is_host' => false,
                'is_gamemaster' => false,
            ])->save();

            $nextHost = $room->players()
                ->whereNull('left_at')
                ->where('is_spectator', false)
                ->orderBy('seat')
                ->first();

            if ($nextHost instanceof GamePlayer) {
                $nextHost->forceFill(['is_host' => true])->save();
            } elseif ($room->players()->whereNull('left_at')->where('is_spectator', false)->doesntExist()) {
                $room->status = 'closed';
            }

            $this->record($room, $profile, $player, 'leave', []);

            return ['ok' => true, 'version' => $room->version];
        });
    }

    /**
     * Presence + idle cleanup for games that opt in (config games.subdomains.{slug}.presence).
     * Lazy and throttled: one cheap query per game every `sweep_every` seconds, then a short
     * locked transaction per affected room. Idempotent: a second run finds nothing to do.
     *
     * @return int rooms touched
     */
    public function sweep(CompanyProfile $profile, bool $force = false): int
    {
        $rules = $this->presenceRules($profile);

        if ($rules === null) {
            return 0;
        }

        try {
            if (! $force && ! Cache::add('games.sweep.'.$profile->id, 1, $rules['sweep_every'])) {
                return 0;
            }
        } catch (Throwable $exception) {
            report($exception);

            return 0;
        }

        $now = now();
        $staleBefore = $now->copy()->subSeconds($rules['grace']);
        $waitingBefore = $now->copy()->subSeconds($rules['waiting_idle']);
        $playingBefore = $now->copy()->subSeconds($rules['playing_idle']);

        $codes = GameRoom::query()
            ->where('company_profile_id', $profile->id)
            ->whereIn('status', ['waiting', 'playing'])
            ->where(function ($query) use ($staleBefore, $waitingBefore, $playingBefore): void {
                $query->where(fn ($q) => $q->where('status', 'waiting')->where('updated_at', '<', $waitingBefore))
                    ->orWhere(fn ($q) => $q->where('status', 'playing')->where('updated_at', '<', $playingBefore))
                    ->orWhereHas('players', fn ($q) => $q->whereNull('left_at')->whereNotNull('last_seen_at')->where('last_seen_at', '<', $staleBefore))
                    ->orWhereDoesntHave('players', fn ($q) => $q->whereNull('left_at')->where('is_spectator', false));
            })
            ->orderBy('id')
            ->limit(50)
            ->pluck('code');

        $touched = 0;

        foreach ($codes as $code) {
            try {
                if ($this->transaction(fn (): array => $this->reap($profile, (string) $code, $staleBefore, $waitingBefore, $playingBefore))['changed']) {
                    $touched++;
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        }

        return $touched;
    }

    /**
     * @return array{changed: bool}
     */
    private function reap(CompanyProfile $profile, string $code, Carbon $staleBefore, Carbon $waitingBefore, Carbon $playingBefore): array
    {
        $room = $this->lockRoom($profile, $code);

        if (! in_array($room->status, ['waiting', 'playing'], true)) {
            return ['changed' => false];
        }

        // Decide idleness before any write below bumps updated_at.
        $idle = $room->updated_at !== null && $room->updated_at->lt($room->status === 'waiting' ? $waitingBefore : $playingBefore);
        $changed = false;

        $gone = $room->players()
            ->whereNull('left_at')
            ->whereNotNull('last_seen_at')
            ->where('last_seen_at', '<', $staleBefore)
            ->get();

        foreach ($gone as $player) {
            $player->forceFill(['left_at' => now(), 'is_host' => false, 'is_gamemaster' => false])->save();
            $this->record($room, $profile, $player, 'leave', ['reason' => 'timeout']);
            $changed = true;
        }

        $seated = $room->players()->whereNull('left_at')->where('is_spectator', false)->orderBy('seat')->get();
        $reason = $idle ? 'idle' : ($seated->isEmpty() ? 'empty' : null);

        if ($reason !== null) {
            $room->status = 'closed';
            $this->record($room, $profile, null, 'closed', ['reason' => $reason]);

            return ['changed' => true];
        }

        if (! $seated->contains(fn (GamePlayer $p): bool => $p->is_host)) {
            $next = $seated->first();
            $next->forceFill(['is_host' => true])->save();
            $this->record($room, $profile, $next, 'host', ['reason' => 'timeout']);
            $changed = true;
        }

        return ['changed' => $changed];
    }

    /** Heartbeat write, at most every 15 s per player so polling stays cheap. */
    private function touchPresence(GamePlayer $player): void
    {
        if ($player->last_seen_at !== null && $player->last_seen_at->gt(now()->subSeconds(15))) {
            return;
        }

        GamePlayer::query()->whereKey($player->id)->update(['last_seen_at' => now()]);
    }

    /**
     * @return array{grace: int, waiting_idle: int, playing_idle: int, sweep_every: int}|null
     */
    private function presenceRules(CompanyProfile $profile): ?array
    {
        $rules = config('games.subdomains.'.strtolower($profile->subdomain).'.presence');

        if (! is_array($rules)) {
            return null;
        }

        return [
            'grace' => max(30, (int) ($rules['grace'] ?? 90)),
            'waiting_idle' => max(60, (int) ($rules['waiting_idle'] ?? 900)),
            'playing_idle' => max(60, (int) ($rules['playing_idle'] ?? 1800)),
            'sweep_every' => max(5, (int) ($rules['sweep_every'] ?? 20)),
        ];
    }

    public function token(Request $request): string
    {
        $token = (string) ($request->bearerToken() ?: $request->header('X-Player-Token', ''));

        if ($token === '') {
            throw new GameRoomException('A player token is required.', 401);
        }

        return $token;
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    /**
     * Game master is the logged-in admin account. No shared key: the typed
     * code (if an old client still sends one) is ignored.
     *
     * @return array<string, mixed>
     */
    public function claimGameMaster(CompanyProfile $profile, string $code, string $token, bool $isAdmin): array
    {
        if (! $isAdmin) {
            throw new GameRoomException('Hanya akun admin yang bisa jadi gamemaster.', 403);
        }

        return $this->transaction(function () use ($profile, $code, $token): array {
            $room = $this->lockRoom($profile, $this->code($code));
            $player = $this->player($room, $token);

            if ($room->status === 'closed') {
                throw new GameRoomException('This room is closed.');
            }

            if (! $player->is_gamemaster) {
                $player->forceFill(['is_gamemaster' => true])->save();
                $this->record($room, $profile, $player, 'gamemaster', []);
            }

            return $this->present($room->refresh(), $player->refresh());
        });
    }

    /** GM powers (private lobbies) belong to the logged-in admin session only; ?gm= and X-Game-Master are ignored. */
    public function isGameMaster(Request $request): bool
    {
        return MembersOnlyGames::user()?->isAdmin() === true;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function openRoom(CompanyProfile $profile, array $data, int $defaultMaxPlayers): array
    {
        $state = $data['state'] ?? [];
        $private = $data['private'] ?? [];
        $this->assertDocument($state, 'state', (int) config('games.state_max_bytes'));
        $this->assertDocument($private, 'private', (int) config('games.private_max_bytes'));

        $room = $this->insertRoom($profile, [
            'visibility' => $data['visibility'] ?? 'private',
            'max_players' => (int) ($data['maxPlayers'] ?? $defaultMaxPlayers),
            'state' => $state,
        ]);

        return $this->seat($room, $profile, $data['displayName'], false, $private, 'create');
    }

    /**
     * @param  array<string, mixed>  $private
     * @return array<string, mixed>
     */
    private function seat(GameRoom $room, CompanyProfile $profile, string $name, bool $spectator, array $private, string $type = 'join'): array
    {
        $this->assertDocument($private, 'private', (int) config('games.private_max_bytes'));
        $issued = $this->addPlayer($room, $this->displayName($name), $spectator, $private);
        $this->record($room, $profile, $issued['player'], $type, []);

        return $this->present($room->refresh(), $issued['player']->refresh(), $issued['token']);
    }

    /**
     * @param  array{visibility: string, max_players: int, state: array<mixed>}  $attributes
     */
    private function insertRoom(CompanyProfile $profile, array $attributes): GameRoom
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $code = $this->makeCode();
            $taken = GameRoom::query()
                ->where('company_profile_id', $profile->id)
                ->where('code', $code)
                ->exists();

            if ($taken) {
                continue;
            }

            return GameRoom::query()->create([
                'company_profile_id' => $profile->id,
                'code' => $code,
                'visibility' => $attributes['visibility'],
                'status' => 'waiting',
                'max_players' => $attributes['max_players'],
                'state' => $attributes['state'],
                'version' => 0,
            ]);
        }

        throw new GameRoomException('Could not open a room.', 500);
    }

    /**
     * @param  array<mixed>  $private
     * @return array{player: GamePlayer, token: string}
     */
    private function addPlayer(GameRoom $room, string $name, bool $spectator, array $private): array
    {
        $token = Str::random(48);
        $seat = null;
        $host = false;

        if (! $spectator) {
            $maxSeat = $room->players()->max('seat');
            $seat = $maxSeat === null ? 0 : ((int) $maxSeat + 1);
            $host = $this->seatedCount($room) === 0;
        }

        $player = GamePlayer::query()->create([
            'game_room_id' => $room->id,
            'display_name' => $name,
            'user_id' => $this->actorId,
            'seat' => $seat,
            'token_hash' => hash('sha256', $token),
            'is_host' => $host,
            'is_spectator' => $spectator,
            'is_gamemaster' => $this->actorIsAdmin(),
            'private_state' => $private,
        ]);

        return ['player' => $player, 'token' => $token];
    }

    /**
     * @param  array<mixed>  $payload
     */
    private function record(GameRoom $room, CompanyProfile $profile, ?GamePlayer $player, string $type, array $payload): void
    {
        $room->version++;
        $room->save();

        $room->events()->create([
            'game_player_id' => $player?->id,
            'version' => $room->version,
            'type' => $type,
            'payload' => $payload,
        ]);

        $this->pendingBroadcasts[] = [
            'subdomain' => $profile->subdomain,
            'code' => $room->code,
            'version' => $room->version,
        ];
    }

    /**
     * @param  callable(): array<string, mixed>  $callback
     * @return array<string, mixed>
     */
    private function transaction(callable $callback): array
    {
        try {
            $result = DB::transaction($callback);
        } catch (Throwable $exception) {
            $this->pendingBroadcasts = [];

            throw $exception;
        }

        $this->flushBroadcasts();

        return $result;
    }

    private function flushBroadcasts(): void
    {
        $pending = $this->pendingBroadcasts;
        $this->pendingBroadcasts = [];

        foreach ($pending as $event) {
            try {
                broadcast(new GameRoomUpdated($event['subdomain'], $event['code'], $event['version']));
            } catch (Throwable $exception) {
                report($exception);
            }
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function present(GameRoom $room, GamePlayer $player, ?string $token = null, ?int $since = null): array
    {
        $players = $room->players()
            ->with('user')
            ->whereNull('left_at')
            ->get()
            ->sort(function (GamePlayer $left, GamePlayer $right): int {
                $seat = ($left->seat === null) <=> ($right->seat === null);

                return $seat !== 0 ? $seat : (($left->seat ?? 0) <=> ($right->seat ?? 0));
            })
            ->values();

        $events = $room->events()
            ->when($since !== null, fn ($query) => $query->where('version', '>', $since))
            ->orderByDesc('version')
            ->limit(50)
            ->get()
            ->sortBy('version')
            ->values();

        $body = [
            'roomId' => $room->id,
            'code' => $room->code,
            'visibility' => $room->visibility,
            'status' => $room->status,
            'version' => $room->version,
            'maxPlayers' => $room->max_players,
            'host' => $player->is_host,
            'spectator' => $player->is_spectator,
            'gamemaster' => $player->is_gamemaster,
            'playerId' => $player->id,
            'state' => $room->state ?? [],
            'private' => $player->private_state ?? [],
            'players' => $players->map(fn (GamePlayer $member): array => [
                'id' => $member->id,
                'displayName' => $member->shownName(),
                'seat' => $member->seat,
                'host' => $member->is_host,
                'spectator' => $member->is_spectator,
                'gamemaster' => $member->is_gamemaster,
            ])->all(),
            'events' => $events->map(fn ($event): array => [
                'version' => $event->version,
                'type' => $event->type,
                'payload' => $event->payload ?? [],
                'playerId' => $event->game_player_id,
                'createdAt' => $event->created_at?->toIso8601String(),
            ])->all(),
            'websocket' => [
                'channel' => 'game.'.$room->profile()->value('subdomain').'.'.$room->code,
                'event' => 'room.updated',
            ],
            'updatedAt' => $room->updated_at?->toIso8601String(),
        ];

        if ($token !== null) {
            $body['playerToken'] = $token;
        }

        return $body;
    }

    private function findPublicSeat(CompanyProfile $profile): ?GameRoom
    {
        $rooms = GameRoom::query()
            ->where('company_profile_id', $profile->id)
            ->where('visibility', 'public')
            ->where('status', 'waiting')
            ->orderBy('id')
            ->lockForUpdate()
            ->limit(25)
            ->get();

        foreach ($rooms as $room) {
            if ($this->seatedCount($room) < $room->max_players) {
                return $room;
            }
        }

        return null;
    }

    private function lockRoom(CompanyProfile $profile, string $code): GameRoom
    {
        $room = GameRoom::query()
            ->where('company_profile_id', $profile->id)
            ->where('code', $code)
            ->lockForUpdate()
            ->first();

        if (! $room instanceof GameRoom) {
            throw new GameRoomException('Room not found.', 404);
        }

        return $room;
    }

    private function findRoom(CompanyProfile $profile, string $code): GameRoom
    {
        $room = GameRoom::query()
            ->where('company_profile_id', $profile->id)
            ->where('code', $code)
            ->first();

        if (! $room instanceof GameRoom) {
            throw new GameRoomException('Room not found.', 404);
        }

        return $room;
    }

    private function player(GameRoom $room, string $token): GamePlayer
    {
        $player = $room->players()
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('left_at')
            ->first();

        if (! $player instanceof GamePlayer) {
            throw new GameRoomException('You are not a member of this room.', 403);
        }

        return $player;
    }

    private function seatedCount(GameRoom $room): int
    {
        return $room->players()->whereNull('left_at')->where('is_spectator', false)->count();
    }

    private function code(string $code): string
    {
        $code = strtoupper(trim($code));

        if (! preg_match('/^[A-Z2-9]{6}$/', $code)) {
            throw new GameRoomException('Room code is invalid.', 422);
        }

        return $code;
    }

    private function makeCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $code = '';

        for ($i = 0; $i < 6; $i++) {
            $code .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $code;
    }

    /**
     * @return array{minPlayers: int, maxPlayers: int, defaultMaxPlayers: int, spectators: int}
     */
    private function roomLimits(CompanyProfile $profile): array
    {
        $override = config('games.subdomains.'.strtolower($profile->subdomain));
        $override = is_array($override) ? $override : [];

        $min = (int) config('games.max_players_min', 2);
        $max = (int) ($override['max_players_max'] ?? config('games.max_players_max', 16));
        $default = (int) ($override['default_max_players'] ?? config('games.default_max_players', 4));

        return [
            'minPlayers' => $min,
            'maxPlayers' => $max,
            'defaultMaxPlayers' => max($min, min($default, $max)),
            'spectators' => (int) ($override['spectator_limit'] ?? config('games.spectator_limit', 20)),
        ];
    }

    /**
     * @param  array{minPlayers: int, maxPlayers: int, defaultMaxPlayers: int, spectators: int}  $limits
     * @return list<string>
     */
    private function maxPlayersRules(array $limits): array
    {
        return ['sometimes', 'integer', 'min:'.$limits['minPlayers'], 'max:'.$limits['maxPlayers']];
    }

    private function displayName(string $name): string
    {
        $name = trim((string) preg_replace('/\s+/', ' ', $name));

        if ($name === '') {
            throw new GameRoomException('A display name is required.', 422);
        }

        return $name;
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $rules
     * @return array<string, mixed>
     */
    private function validate(array $input, array $rules): array
    {
        if (array_key_exists('displayName', $input) && is_string($input['displayName'])) {
            $input['displayName'] = trim((string) preg_replace('/\s+/', ' ', $input['displayName']));
        }

        /** @var array<string, mixed> $data */
        $data = Validator::make($input, $rules)->validate();

        return $data;
    }

    /**
     * @param  array<mixed>  $document
     */
    private function assertDocument(array $document, string $field, int $maxBytes): void
    {
        $json = json_encode($document);

        if ($json === false || strlen($json) > $maxBytes) {
            throw new GameRoomException(ucfirst($field).' is too large.', 422);
        }
    }
}
