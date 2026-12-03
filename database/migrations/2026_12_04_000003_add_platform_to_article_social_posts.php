<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Platform-agnostic source for "Kata netizen" (x, youtube, instagram, …). URL is required; existing X rows are backfilled.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_social_posts', function (Blueprint $table) {
            $table->string('platform', 20)->default('x')->after('article_id');
            $table->string('source_url', 500)->nullable()->after('handle');
        });

        foreach (DB::table('article_social_posts')->orderBy('id')->get() as $row) {
            $url = 'https://x.com/'.$row->handle.'/status/'.$row->tweet_id;
            DB::table('article_social_posts')->where('id', $row->id)->update([
                'platform' => 'x',
                'source_url' => $url,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('article_social_posts', function (Blueprint $table) {
            $table->dropColumn(['platform', 'source_url']);
        });
    }
};
