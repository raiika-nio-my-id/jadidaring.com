<?php

return [

    /*
    | Games pinned to the very top of /game (every sort), in this order.
    */

    'pinned' => ['drawquarium', 'langitbersama'],

    /*
    |--------------------------------------------------------------------------
    | Shared multiplayer store
    |--------------------------------------------------------------------------
    |
    | Every game subdomain uses this one database. Rooms are isolated by the
    | company profile that owns the subdomain. Browsers never receive a
    | database password; they use /api/game and the Reverb websocket.
    |
    */

    'state_max_bytes' => (int) env('GAME_STATE_MAX_BYTES', 200_000),

    'private_max_bytes' => (int) env('GAME_PRIVATE_MAX_BYTES', 100_000),

    'payload_max_bytes' => (int) env('GAME_PAYLOAD_MAX_BYTES', 20_000),

    'input_max_bytes' => (int) env('GAME_INPUT_MAX_BYTES', 4_096),

    /*
    |--------------------------------------------------------------------------
    | Room capacity
    |--------------------------------------------------------------------------
    |
    | Ordinary games stay small: create/match accept maxPlayers from 2 to 16,
    | omit it and the room stores 4, and watch stops at 20 spectators.
    |
    | drawquarium and langitbersama share one public room with a crowd.
    | Those primary subdomains override the three numbers below. An explicit
    | maxPlayers is still stored as sent, so those clients should omit it or
    | send the ceiling. Other subdomains are unchanged.
    |
    */

    'max_players_min' => 2,

    'max_players_max' => 16,

    'default_max_players' => 4,

    'spectator_limit' => 20,

    'subdomains' => [
        'drawquarium' => [
            'max_players_max' => 500,
            'default_max_players' => 500,
            'spectator_limit' => 500,
        ],
        'langitbersama' => [
            'max_players_max' => 500,
            'default_max_players' => 500,
            'spectator_limit' => 500,
        ],
        // Presence (opt-in per game): the client sends GET rooms/{code}?presence=1 about every
        // 20 s. A player silent for `grace` seconds counts as left (host moves to the next seat,
        // an empty room closes). Lobbies idle `waiting_idle` seconds and rounds idle
        // `playing_idle` seconds close. Cleanup runs lazily (list/join/match/create), at most
        // once per `sweep_every` seconds per game. Games without this key are unchanged.
        'explodingkitten' => [
            'presence' => [
                'grace' => 90,
                'waiting_idle' => 900,
                'playing_idle' => 1800,
                'sweep_every' => 20,
            ],
        ],
    ],

    /*
    | Game master = the logged-in admin account (session). There is no shared
    | GM key any more: ?gm= / X-Game-Master are ignored and the typed claim
    | POST /api/game/rooms/{code}/gamemaster only succeeds for admins.
    | GAME_GAMEMASTER_SECRET in .env is unused.
    */

];
