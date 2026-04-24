<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('faculty_logins')) {
            Schema::table('faculty_logins', function (Blueprint $table) {
                if (! Schema::hasColumn('faculty_logins', 'logout_time')) {
                    $table->dateTime('logout_time')->nullable();
                }
                if (! Schema::hasColumn('faculty_logins', 'ip_address')) {
                    $table->string('ip_address', 45)->nullable();
                }
                if (! Schema::hasColumn('faculty_logins', 'user_agent')) {
                    $table->string('user_agent', 512)->nullable();
                }
                if (! Schema::hasColumn('faculty_logins', 'activity')) {
                    $table->string('activity', 255)->nullable();
                }
            });

            return;
        }

        Schema::create('faculty_logins', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedInteger('faculty_id');
            $table->dateTime('login_time');
            $table->dateTime('logout_time')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('user_agent', 512)->nullable();
            $table->string('activity', 255)->nullable();
            $table->index(['faculty_id', 'login_time']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faculty_logins');
    }
};
