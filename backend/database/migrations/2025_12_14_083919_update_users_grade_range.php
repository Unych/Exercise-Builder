<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {

    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->foreignId('grade_range_id')
                ->nullable()
                ->after('birthday')
                ->constrained('grade_ranges')
                ->nullOnDelete();

            $table->dropColumn([
                'points',
                'total_points',
                'correct_answers_count',
                'incorrect_answers_count',
                'total_trainings',
                'rating',
                'account_status',
                'class',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {

            $table->string('class')->nullable();
            $table->string('account_status')->nullable();

            $table->integer('points')->default(0);
            $table->integer('total_points')->default(0);
            $table->integer('correct_answers_count')->default(0);
            $table->integer('incorrect_answers_count')->default(0);
            $table->integer('total_trainings')->default(0);
            $table->decimal('rating', 5, 2)->default(0);

            $table->dropConstrainedForeignId('grade_range_id');
        });
    }
};
