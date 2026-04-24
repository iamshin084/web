<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table): void {
            if (! Schema::hasColumn('notifications', 'student_id')) {
                $table->unsignedBigInteger('student_id')->nullable()->after('user_id');
                $table->index(['student_id', 'created_at']);
            }
        });

        // Allow API student-only accounts (no users row) to own rows by student_id.
        try {
            DB::statement('ALTER TABLE notifications MODIFY user_id BIGINT UNSIGNED NULL');
        } catch (\Throwable) {
            // ignore if driver/sync differs
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('notifications')) {
            return;
        }

        Schema::table('notifications', function (Blueprint $table): void {
            if (Schema::hasColumn('notifications', 'student_id')) {
                $table->dropIndex(['student_id', 'created_at']);
                $table->dropColumn('student_id');
            }
        });
    }
};
