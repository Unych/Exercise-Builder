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
        Schema::create('trainer_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('trainer_id')->constrained()->onDelete('cascade');
            $table->string('session_token')->unique(); // уникальный токен сессии
            $table->integer('clicks')->default(0); // общее количество кликов
            $table->integer('correct_clicks')->default(0); // правильные клики
            $table->integer('wrong_clicks')->default(0); // ошибочные клики
            $table->integer('time_spent')->default(0); // время в секундах
            $table->integer('points_earned')->default(0); // заработанные очки
            $table->timestamp('completed_at')->nullable(); // когда завершено
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainer_sessions');
    }
};
