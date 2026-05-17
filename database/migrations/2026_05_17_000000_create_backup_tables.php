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
        Schema::create('backup_settings', function (Blueprint $table) {
            $table->string('id')->default('default')->primary();
            $table->string('backup_target')->default('local'); // 'local', 'drive', 'both'
            $table->integer('backup_hour')->default(2); // 0-23
            $table->integer('backup_minute')->default(0); // 0-59
            $table->string('secret_key')->nullable();
            $table->string('google_drive_folder_id')->nullable();
            $table->text('google_service_account_json')->nullable();
            $table->timestamps();
        });

        Schema::create('backup_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('filename');
            $table->string('target'); // 'local', 'drive', 'both'
            $table->string('status'); // 'success', 'failed'
            $table->bigInteger('size_bytes')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        // Insert default setting
        DB::table('backup_settings')->insert([
            'id' => 'default',
            'backup_target' => 'local',
            'backup_hour' => 2,
            'backup_minute' => 0,
            'secret_key' => Str::random(32),
            'created_at' => now(),
            'updated_at' => now()
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('backup_logs');
        Schema::dropIfExists('backup_settings');
    }
};
