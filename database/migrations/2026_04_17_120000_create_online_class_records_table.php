<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table may already exist: learnova_ensure_online_class_records_table() (mysqli) creates it on first visit.
        if (Schema::hasTable('online_class_records')) {
            return;
        }

        Schema::create('online_class_records', function (Blueprint $table) {
            $table->increments('id');
            $table->unsignedInteger('schedule_id')->comment('faculty_schedules.schedule_id / class schedule');
            $table->unsignedInteger('faculty_user_id')->comment('users.user_id of creator');
            $table->string('title', 255)->nullable();
            $table->string('link_url', 2048);
            $table->dateTime('created_at')->useCurrent();

            $table->index('schedule_id', 'idx_ocr_schedule');
            $table->index('faculty_user_id', 'idx_ocr_faculty');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('online_class_records');
    }
};
