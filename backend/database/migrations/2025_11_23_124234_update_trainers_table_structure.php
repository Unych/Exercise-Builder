<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainers', function (Blueprint $table) {

            // удаляем старые поля
            if (Schema::hasColumn('trainers', 'complexity')) {
                $table->dropColumn('complexity');
            }

            if (Schema::hasColumn('trainers', 'points')) {
                $table->dropColumn('points');
            }

            if (Schema::hasColumn('trainers', 'mechanic_type')) {
                $table->dropColumn('mechanic_type');
            }

            // добавляем новый ключ timer
            $table->boolean('timer')->default(false)->after('instructions');
        });
    }

    public function down(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->float('complexity')->nullable();
            $table->integer('points')->nullable();
            $table->string('mechanic_type')->nullable();
            $table->dropColumn('timer');
        });
    }
};
