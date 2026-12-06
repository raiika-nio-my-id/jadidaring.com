<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Optional Indonesian version of a Bed Time Story, served at /id/dongeng/{slug_id}.
 * English stays the primary text in title/body/moral.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bedtime_stories', function (Blueprint $table): void {
            $table->string('title_id', 160)->nullable()->after('moral');
            $table->string('slug_id', 160)->nullable()->unique()->after('title_id');
            $table->string('author_origin_id', 120)->nullable()->after('slug_id');
            $table->string('summary_id', 300)->nullable()->after('author_origin_id');
            $table->longText('body_id')->nullable()->after('summary_id');
            $table->text('moral_id')->nullable()->after('body_id');
        });
    }

    public function down(): void
    {
        Schema::table('bedtime_stories', function (Blueprint $table): void {
            $table->dropUnique(['slug_id']);
            $table->dropColumn(['title_id', 'slug_id', 'author_origin_id', 'summary_id', 'body_id', 'moral_id']);
        });
    }
};
