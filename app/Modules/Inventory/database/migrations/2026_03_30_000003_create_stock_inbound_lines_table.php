<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_inbound_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stock_inbound_id')->constrained('stock_inbounds')->cascadeOnDelete();
            $table->uuid('item_id')->index(); // Removed FK to preserve history
            $table->uuid('item_variant_id')->nullable()->index();
            $table->string('item_name')->nullable();
            $table->string('variant_name')->nullable();
            $table->decimal('quantity', 15, 2);
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_inbound_lines');
    }
};
