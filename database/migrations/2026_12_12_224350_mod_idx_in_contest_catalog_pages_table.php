<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contest_catalog_pages', function (Blueprint $table) {
            $table->dropUnique('sequence_idx');
            $table->unique(['contest_id', 'page'], 'sequence_idx');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contest_catalog_pages', function (Blueprint $table) {
            $table->dropUnique('sequence_idx');
            $table->unique(['contest_id', 'page', 'id'], 'sequence_idx');
        });
    }
};
