<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Discussion question + reaction poll per article (null = generic per-topic fallback in App\Services\ArticlePoll),
// one vote per device, and up to 3 public X post links per article ("Kata netizen", official embeds only).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('poll_question', 160)->nullable();
            $table->json('poll_options')->nullable();
        });

        Schema::create('article_poll_votes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedTinyInteger('option');
            $table->char('voter_hash', 64);
            $table->char('ip_hash', 64);
            $table->timestamps();
            $table->unique(['article_id', 'voter_hash']);
            $table->index(['article_id', 'ip_hash', 'created_at']);
        });

        Schema::create('article_social_posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->string('tweet_id', 25);
            $table->string('handle', 20);
            $table->unsignedTinyInteger('position')->default(0);
            $table->timestamps();
            $table->unique(['article_id', 'tweet_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_social_posts');
        Schema::dropIfExists('article_poll_votes');
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['poll_question', 'poll_options']);
        });
    }
};
