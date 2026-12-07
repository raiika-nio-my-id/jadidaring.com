<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Sports: football, Timnas, Liga 1, badminton, MotoGP/F1. New articles only; older sports stories keep their topic and URL.
        $now = now();

        DB::table('news_topics')->insertOrIgnore([
            'slug' => 'olahraga', 'name' => 'Olahraga', 'enabled' => true,
            'articles_per_day' => 0,
            'min_sources' => 2,
            'created_at' => $now, 'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        DB::table('news_topics')->where('slug', 'olahraga')->delete();
    }
};
