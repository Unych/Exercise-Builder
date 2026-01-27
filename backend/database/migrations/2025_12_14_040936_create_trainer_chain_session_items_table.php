<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('trainer_chain_session_items', function (Blueprint $table) {
            $table->id();

            $table->foreignId('chain_session_id')
                ->constrained('trainer_chain_sessions')
                ->cascadeOnDelete();

            $table->foreignId('trainer_id')
                ->constrained('trainers')
                ->cascadeOnDelete();

            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();

            $table->unsignedInteger('correct_answers')->default(0);
            $table->unsignedInteger('total_answers')->default(0);
            $table->unsignedInteger('time_spent')->default(0);

            $table->boolean('is_completed')->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('trainer_chain_session_items');
    }
};
