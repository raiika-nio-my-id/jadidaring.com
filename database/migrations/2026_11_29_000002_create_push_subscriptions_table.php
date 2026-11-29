<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->text('endpoint');
            $table->char('endpoint_hash', 64)->unique();
            $table->string('public_key', 255);
            $table->string('auth_token', 255);
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('must_know')->default(false);
            $table->boolean('all_topics')->default(false);
            $table->json('topics')->nullable();
            $table->boolean('bedtime_stories')->default(false);
            $table->timestamp('last_notified_at')->nullable();
            $table->timestamps();
            $table->index('bedtime_stories');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->boolean('is_must_know')->default(false)->index();
            $table->timestamp('push_notified_at')->nullable();
        });

        Schema::table('bedtime_stories', function (Blueprint $table) {
            $table->timestamp('push_notified_at')->nullable();
        });

        // Everything that already exists counts as notified: only new publications ever push.
        DB::table('articles')->update(['push_notified_at' => now()]);
        DB::table('bedtime_stories')->where('status', 'published')->where('published_at', '<=', now())->update(['push_notified_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('bedtime_stories', function (Blueprint $table) {
            $table->dropColumn('push_notified_at');
        });

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex(['is_must_know']);
            $table->dropColumn(['is_must_know', 'push_notified_at']);
        });

        Schema::dropIfExists('push_subscriptions');
    }
};
