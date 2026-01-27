<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->renameColumn('recommendations', 'recommendation_ids');
        });
    }

    public function down(): void
    {
        Schema::table('trainer_chains', function (Blueprint $table) {
            $table->renameColumn('recommendation_ids', 'recommendations');
        });
    }
};
