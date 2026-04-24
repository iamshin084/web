<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('reminders', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('title');
            $table->text('description')->nullable();
            $table->datetime('reminder_date');
            $table->datetime('reminder_time')->nullable();
            $table->string('color')->default('#198754');
            $table->boolean('is_completed')->default(false);
            $table->timestamps();
            
            $table->foreign('user_id')->references('id')->on('users')->onDelete('cascade');
            $table->index('reminder_date');
        });
    }

    public function down()
    {
        Schema::dropIfExists('reminders');
    }
};