<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Per-article AI impact meter: the label, scale, and value are chosen per story (not by topic).
// All fields nullable; a complete set is required to show the card. No LLM call at request time.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('meter_label', 80)->nullable();
            $table->unsignedTinyInteger('meter_value')->nullable();
            $table->string('meter_min_label', 24)->nullable();
            $table->string('meter_max_label', 24)->nullable();
            $table->string('meter_reason', 240)->nullable();
            $table->string('meter_tone', 16)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->dropColumn(['meter_label', 'meter_value', 'meter_min_label', 'meter_max_label', 'meter_reason', 'meter_tone']);
        });
    }
};
