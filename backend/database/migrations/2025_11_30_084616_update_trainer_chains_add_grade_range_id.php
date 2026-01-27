<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->foreignId('grade_range_id')
                ->after('trainers')
                ->nullable()
                ->constrained('grade_ranges');

            $table->dropColumn('grade_range');
        });
    }

    public function down(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->string('grade_range')->nullable()->after('trainers');

            $table->dropForeign(['grade_range_id']);
            $table->dropColumn('grade_range_id');
        });
    }
};
