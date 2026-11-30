<?php

/**
 * To consent jury on circuit (no section, general) we introduce
 *  the NULL value as valid for section_id column
 */

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('contest_juries', function (Blueprint $table) {

            $table->char('section_id', 36)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->nullable()
                ->comment('fk: contest_sections.id, null for general contest-circuit')
                ->change();

            // $table->foreign('section_id')
            //     ->references('id')
            //     ->on('contest_sections')
            //     ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('contest_juries', function (Blueprint $table) {
            $table->dropForeign(['section_id']);

            $table->char('section_id', 36)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->nullable(false)
                ->comment('fk: contest_sections.id')
                ->change();
        });
    }
};
