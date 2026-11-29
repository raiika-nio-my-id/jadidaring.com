<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Presence heartbeat for games that opt in (config games.subdomains.{slug}.presence).
 * Null = a client that never sent a heartbeat; those players are only judged by room idle time.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_players', function (Blueprint $table) {
            $table->timestamp('last_seen_at')->nullable()->after('left_at');
        });
    }

    public function down(): void
    {
        Schema::table('game_players', function (Blueprint $table) {
            $table->dropColumn('last_seen_at');
        });
    }
};
