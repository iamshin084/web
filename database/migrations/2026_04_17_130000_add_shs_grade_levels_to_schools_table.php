<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Extends legacy `schools` (id, name) with SHS grades offered for Manage Programs flow:
 * admin picks grade first, then sees programs for that school.
 * Value is comma-separated: "11", "12", or "11,12" (default).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            if (! Schema::hasColumn('schools', 'shs_grade_levels')) {
                $table->string('shs_grade_levels', 64)
                    ->default('11,12')
                    ->comment('SHS grades offered: comma-separated 11,12');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('schools')) {
            return;
        }

        Schema::table('schools', function (Blueprint $table) {
            if (Schema::hasColumn('schools', 'shs_grade_levels')) {
                $table->dropColumn('shs_grade_levels');
            }
        });
    }
};
