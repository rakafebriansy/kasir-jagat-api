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
        Schema::create('outlet_users', function (Blueprint $table) {
            $table->primary(['user_id', 'outlet_id']);
            $table->foreignUuid('user_id')->constrained('users');
            $table->foreignUuid('outlet_id')->constrained('outlets');

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('outlet_users');
    }
};
