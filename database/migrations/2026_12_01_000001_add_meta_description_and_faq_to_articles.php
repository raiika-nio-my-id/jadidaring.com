<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Optional SEO fields: a search-snippet description (falls back to the summary) and a visible FAQ
// ([{q, a}], rendered on the page plus FAQPage JSON-LD). Both null for every existing article.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('meta_description', 160)->nullable();
            $table->json('faq')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['meta_description', 'faq']);
        });
    }
};
