<?php

/**
 * enlarge layout_type to 24 char
 * why: to contain 'image-left-caption'
 * why: maintain char() instead varchar()? yes, because it's a code, not a text
 */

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
            $table->dropForeign('contest_catalog_pages_layout_type_foreign');
        });

        Schema::table('contest_catalog_pages_layout_sets', function (Blueprint $table) {
            $table->char('layout_type', 24)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->change();
        });

        Schema::table('contest_catalog_pages', function (Blueprint $table) {
            $table->char('layout_type', 24)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->comment('fk: contest_catalog_pages_layout_sets.layout_type')
                ->change();

            $table->foreign(['layout_type'])
                ->references(['layout_type'])
                ->on('contest_catalog_pages_layout_sets')
                ->onUpdate('restrict')
                ->onDelete('restrict');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contest_catalog_pages', function (Blueprint $table) {
            $table->dropForeign('contest_catalog_pages_layout_type_foreign');
        });

        Schema::table('contest_catalog_pages_layout_sets', function (Blueprint $table) {
            $table->char('layout_type', 16)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->change();
        });

        Schema::table('contest_catalog_pages', function (Blueprint $table) {
            $table->char('layout_type', 16)
                ->charset('ascii')
                ->collation('ascii_general_ci')
                ->comment('fk: contest_catalog_pages_layout_sets.layout_type')
                ->change();

            $table->foreign(['layout_type'])
                ->references(['layout_type'])
                ->on('contest_catalog_pages_layout_sets')
                ->onUpdate('restrict')
                ->onDelete('restrict');
        });
    }
};
