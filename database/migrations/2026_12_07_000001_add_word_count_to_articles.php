<?php

use App\Models\Article;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Body word count, kept by Article::saving(); thin articles (below news_noindex_min_words) are noindexed and left out of the sitemaps. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->unsignedInteger('word_count')->nullable()->after('body');
        });

        DB::table('articles')->select(['id', 'body'])->orderBy('id')->chunkById(200, function ($rows): void {
            foreach ($rows as $row) {
                DB::table('articles')->where('id', $row->id)->update(['word_count' => Article::countWords((string) $row->body)]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropColumn('word_count');
        });
    }
};
