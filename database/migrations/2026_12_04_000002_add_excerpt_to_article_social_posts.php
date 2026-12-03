<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Curation-time snapshot of a public X post (name, short excerpt, time) so the article can
// render a native "Kata netizen" card without calling X or loading widgets.js at request time.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('article_social_posts', function (Blueprint $table) {
            $table->string('display_name', 80)->nullable();
            $table->string('excerpt', 500)->nullable();
            $table->timestamp('posted_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('article_social_posts', function (Blueprint $table) {
            $table->dropColumn(['display_name', 'excerpt', 'posted_at']);
        });
    }
};
