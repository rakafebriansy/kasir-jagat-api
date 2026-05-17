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
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->string('telegram_bot_token')->nullable()->after('secret_key');
            $table->string('telegram_chat_id')->nullable()->after('telegram_bot_token');
            $table->dropColumn(['google_drive_folder_id', 'google_service_account_json']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('backup_settings', function (Blueprint $table) {
            $table->string('google_drive_folder_id', 100)->nullable();
            $table->text('google_service_account_json')->nullable();
            $table->dropColumn(['telegram_bot_token', 'telegram_chat_id']);
        });
    }
};
