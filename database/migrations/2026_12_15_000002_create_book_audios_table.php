<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('book_audios', function (Blueprint $t) {
            $t->char('cache_key', 64)->primary();
            $t->string('inst', 64);
            $t->string('book_id', 64);
            $t->string('language', 16);
            $t->char('text_hash', 64);
            $t->string('model');
            $t->string('voice');
            $t->string('audio_path');
            $t->unsignedInteger('file_size');
            $t->unsignedBigInteger('play_count')->default(0);
            $t->timestamps();
            $t->index(['inst','book_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('book_audios'); }
};
