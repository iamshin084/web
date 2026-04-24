<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (! Schema::hasColumn('students', 'api_token')) {
                $table->string('api_token', 128)->nullable()->index();
            }
            if (! Schema::hasColumn('students', 'api_token_expires_at')) {
                $table->timestamp('api_token_expires_at')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('students', function (Blueprint $table) {
            if (Schema::hasColumn('students', 'api_token')) {
                $table->dropColumn('api_token');
            }
            if (Schema::hasColumn('students', 'api_token_expires_at')) {
                $table->dropColumn('api_token_expires_at');
            }
        });
    }
};
