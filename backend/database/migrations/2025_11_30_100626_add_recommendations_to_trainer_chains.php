<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->json('recommendations')
                ->nullable()
                ->after('trainers');
        });
    }

    public function down(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->dropColumn('recommendations');
        });
    }
};
