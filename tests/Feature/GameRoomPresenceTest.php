<?php

namespace Tests\Feature;

use App\Events\GameRoomUpdated;
use App\Models\CompanyProfile;
use App\Models\GamePlayer;
use App\Models\GameRoom;
use App\Services\GameRoomService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Tests\TestCase;

class GameRoomPresenceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['singlepage.members_only_games' => '']);

        Event::fake([GameRoomUpdated::class]);
    }

    public function test_heartbeat_records_presence_only_when_asked_and_only_for_opted_in_games(): void
    {
        $this->publish('explodingkitten');
        $this->publish('coratcoret');
        $kitten = $this->open('explodingkitten', 'Ada');
        $corat = $this->open('coratcoret', 'Bayu');

        $this->beat('explodingkitten', $kitten, false)->assertOk();
        $this->assertNull($this->player($kitten)->last_seen_at);

        $this->beat('explodingkitten', $kitten)->assertOk()->assertJsonPath('unchanged', true);
        $this->assertNotNull($this->player($kitten)->last_seen_at);

        $this->beat('coratcoret', $corat)->assertOk();
        $this->assertNull($this->player($corat)->last_seen_at);
    }

    public function test_silent_host_is_released_and_the_next_seat_becomes_host(): void
    {
        $this->publish('explodingkitten');
        $host = $this->open('explodingkitten', 'Ada', 'public');
        $guest = $this->join('explodingkitten', $host['code'], 'Bayu');
        $this->beat('explodingkitten', $host);
        $this->beat('explodingkitten', $guest);

        $this->travel(60)->seconds();
        $this->beat('explodingkitten', $guest);
        $this->travel(40)->seconds();

        $rooms = $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')->assertOk()->json('rooms');

        $this->assertSame([$host['code']], array_column($rooms, 'code'));
        $this->assertSame(1, $rooms[0]['seated']);
        $this->assertNotNull($this->player($host)->left_at);
        $this->assertTrue($this->player($guest)->is_host);
        $this->beat('explodingkitten', $host)->assertForbidden();
        $this->withToken($guest['playerToken'])->getJson('http://jadidaring.test/explodingkitten/api/game/rooms/'.$guest['code'].'?presence=1')->assertOk()->assertJsonPath('host', true)->assertJsonCount(1, 'players');
    }

    public function test_room_closes_when_its_last_player_goes_silent_and_match_opens_a_fresh_one(): void
    {
        $this->publish('explodingkitten');
        $dead = $this->open('explodingkitten', 'Ada', 'public');
        $this->beat('explodingkitten', $dead);

        $this->travel(2)->minutes();

        $fresh = $this->postJson('http://jadidaring.test/explodingkitten/api/game/rooms/match', ['displayName' => 'Cici'])->assertOk()->json();

        $this->assertNotSame($dead['code'], $fresh['code']);
        $this->assertSame('closed', GameRoom::query()->where('code', $dead['code'])->value('status'));
        $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'rooms')
            ->assertJsonPath('rooms.0.code', $fresh['code']);
    }

    public function test_legacy_players_without_heartbeat_are_judged_by_room_idle_time(): void
    {
        $this->publish('explodingkitten');
        $lobby = $this->open('explodingkitten', 'Ada', 'public');
        $round = $this->open('explodingkitten', 'Bayu', 'public');
        $this->setStatus('explodingkitten', $round, 'playing');

        $this->travel(14)->minutes();
        $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')->assertOk()->assertJsonCount(2, 'rooms');

        $this->travel(2)->minutes();
        $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'rooms')
            ->assertJsonPath('rooms.0.code', $round['code']);

        $this->travel(15)->minutes();
        $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')->assertOk()->assertJsonCount(0, 'rooms');

        $this->assertSame('closed', GameRoom::query()->where('code', $lobby['code'])->value('status'));
        $this->assertSame('closed', GameRoom::query()->where('code', $round['code'])->value('status'));
        $this->assertDatabaseHas('game_events', ['type' => 'closed', 'version' => GameRoom::query()->where('code', $lobby['code'])->value('version')]);
    }

    public function test_sweep_is_idempotent_and_never_touches_games_that_did_not_opt_in(): void
    {
        $this->publish('explodingkitten');
        $this->publish('coratcoret');
        $this->open('explodingkitten', 'Ada', 'public');
        $corat = $this->open('coratcoret', 'Bayu', 'public');
        $this->beat('coratcoret', $corat);

        $this->travel(2)->days();

        $service = app(GameRoomService::class);
        $kitten = CompanyProfile::query()->where('subdomain', 'explodingkitten')->firstOrFail();
        $coratProfile = CompanyProfile::query()->where('subdomain', 'coratcoret')->firstOrFail();

        $this->assertSame(1, $service->sweep($kitten, true));
        $this->assertSame(0, $service->sweep($kitten, true));
        $this->assertSame(0, $service->sweep($coratProfile, true));

        $this->getJson('http://jadidaring.test/coratcoret/api/game/rooms')
            ->assertOk()
            ->assertJsonCount(1, 'rooms')
            ->assertJsonPath('rooms.0.code', $corat['code']);
    }

    public function test_active_room_with_heartbeats_stays_open(): void
    {
        $this->publish('explodingkitten');
        $host = $this->open('explodingkitten', 'Ada', 'public');

        for ($i = 0; $i < 6; $i++) {
            $this->beat('explodingkitten', $host)->assertOk();
            $this->travel(20)->seconds();
        }

        $this->getJson('http://jadidaring.test/explodingkitten/api/game/rooms')->assertOk()->assertJsonCount(1, 'rooms');
        $this->assertNull($this->player($host)->left_at);
    }

    /** @return array<string, mixed> */
    private function open(string $game, string $name, string $visibility = 'private'): array
    {
        return $this->postJson('http://jadidaring.test/'.$game.'/api/game/rooms', [
            'displayName' => $name,
            'visibility' => $visibility,
        ])->assertOk()->json();
    }

    /** @return array<string, mixed> */
    private function join(string $game, string $code, string $name): array
    {
        return $this->postJson('http://jadidaring.test/'.$game.'/api/game/rooms/join', [
            'code' => $code,
            'displayName' => $name,
        ])->assertOk()->json();
    }

    /** @param array<string, mixed> $room */
    private function beat(string $game, array $room, bool $presence = true): \Illuminate\Testing\TestResponse
    {
        $version = GameRoom::query()->where('code', $room['code'])->value('version');

        return $this->withToken($room['playerToken'])
            ->getJson('http://jadidaring.test/'.$game.'/api/game/rooms/'.$room['code'].'?since='.$version.($presence ? '&presence=1' : ''));
    }

    /** @param array<string, mixed> $room */
    private function setStatus(string $game, array $room, string $status): void
    {
        $this->withToken($room['playerToken'])
            ->postJson('http://jadidaring.test/'.$game.'/api/game/rooms/'.$room['code'].'/actions', [
                'type' => 'status',
                'expectedVersion' => GameRoom::query()->where('code', $room['code'])->value('version'),
                'status' => $status,
            ])->assertOk();
    }

    /** @param array<string, mixed> $room */
    private function player(array $room): GamePlayer
    {
        return GamePlayer::query()->findOrFail($room['playerId']);
    }

    private function publish(string $subdomain): void
    {
        CompanyProfile::factory()->published()->create([
            'subdomain' => $subdomain,
            'html' => '<html><body>'.$subdomain.'</body></html>',
        ]);
    }
}
