<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            // Удаляем старое поле
            if (Schema::hasColumn('trainers', 'old_frame')) {
                $table->dropColumn('old_frame');
            }

            // Медиа поля
            $table->string('icon')->nullable()->after('is_active');
            $table->string('image')->nullable()->change();
            $table->string('video')->nullable()->after('image');
            $table->string('audio')->nullable()->after('video');

            // Механика
            $table->string('mechanic_type')->nullable()->after('instructions');
            $table->json('mechanic_config')->nullable()->after('mechanic_type');
        });
    }

    public function down(): void
    {
        Schema::table('trainers', function (Blueprint $table) {
            $table->dropColumn([
                'icon',
                'video',
                'audio',
                'mechanic_type',
                'mechanic_config',
            ]);

            // Вернуть старое поле если надо
            $table->string('old_frame')->nullable();
        });
    }
};
