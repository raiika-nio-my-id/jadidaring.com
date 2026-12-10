<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            // Article-to-article 301: the old article is hidden (redirect_hid) and its URL sends readers to the target.
            $table->foreignId('redirect_to_article_id')->nullable()->constrained('articles')->nullOnDelete();
            $table->boolean('redirect_hid')->default(false);
            $table->timestamp('redirected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('redirect_to_article_id');
            $table->dropColumn(['redirect_hid', 'redirected_at']);
        });
    }
};
