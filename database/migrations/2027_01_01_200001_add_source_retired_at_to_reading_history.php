<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::table('reading_history', function (Blueprint $table) {
            $table->timestamp('source_retired_at')->nullable();
        });
    }
    public function down(): void {
        Schema::table('reading_history', function (Blueprint $table) {
            $table->dropColumn('source_retired_at');
        });
    }
};
