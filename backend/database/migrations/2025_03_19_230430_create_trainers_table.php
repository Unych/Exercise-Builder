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
        Schema::create('trainers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('type'); // diagnostic, training
            $table->string('category'); // memory, attention, logic, speed
            $table->float('complexity')->default(1.0); // коэффициент сложности
            $table->integer('points')->default(0); // базовое количество очков за прохождение
            $table->boolean('is_active')->default(true);
            $table->string('image')->nullable(); // путь к изображению
            $table->text('instructions')->nullable(); // инструкции по прохождению
            $table->string('old_frame')->nullable(); // старый фрейм
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainers');
    }
};
