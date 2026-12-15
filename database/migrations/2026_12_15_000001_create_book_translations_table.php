<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('book_translations', function (Blueprint $table) {
            $table->char('cache_key', 64)->primary();
            $table->string('inst', 64);
            $table->string('book_id', 64);
            $table->string('target_lang', 12);
            $table->char('source_hash', 64);
            $table->longText('translation_data');
            $table->timestamps();
            $table->index(['inst', 'book_id', 'target_lang'], 'book_translations_scope_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('book_translations');
    }
};
