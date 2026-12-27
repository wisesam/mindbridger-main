<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reading_history', function (Blueprint $table) {
            $table->unsignedInteger('last_toc_idx')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reading_history', function (Blueprint $table) {
            $table->dropColumn('last_toc_idx');
        });
    }
};
