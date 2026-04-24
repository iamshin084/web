<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('ai_chat_sessions', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id'); // ID from users table (faculty or student)
            $table->unsignedInteger('user_type'); // 2 = faculty, 3 = student
            $table->unsignedBigInteger('schedule_id')->nullable(); // class context
            $table->string('title', 255)->default('New Conversation');
            $table->string('course_name', 255)->nullable();
            $table->integer('message_count')->default(0);
            $table->timestamp('last_activity')->useCurrent();
            $table->timestamps();
            
            $table->index(['user_id', 'user_type']);
            $table->index('last_activity');
        });
    }

    public function down()
    {
        Schema::dropIfExists('ai_chat_sessions');
    }
};