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
        Schema::table('users', function (Blueprint $table) {
            // Меняем название поля с blocked_reason на block_reason
            $table->renameColumn('blocked_reason', 'block_reason')->nullable();
            
            // Добавляем новые поля для метаданных блокировки
            $table->timestamp('blocked_at')->nullable()->after('block_reason');
            $table->unsignedBigInteger('blocked_by')->nullable()->after('blocked_at');
            
            // Добавляем поле для последнего входа
            $table->timestamp('last_login_at')->nullable()->after('updated_at');

            // Добавляем внешний ключ на таблицу пользователей
            $table->foreign('blocked_by')
                  ->references('id')
                  ->on('users')
                  ->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Удаляем внешний ключ
            $table->dropForeign(['blocked_by']);
            
            // Удаляем поля
            $table->dropColumn(['blocked_at', 'blocked_by']);
            
            // Возвращаем старое название поля
            $table->renameColumn('block_reason', 'blocked_reason');
        });
    }
};
