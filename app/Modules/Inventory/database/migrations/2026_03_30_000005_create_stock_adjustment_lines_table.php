<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_adjustment_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stock_adjustment_id')->constrained('stock_adjustments')->cascadeOnDelete();
            $table->uuid('item_id')->index(); // Removed FK to preserve history
            $table->uuid('item_variant_id')->nullable()->index();
            $table->string('item_name')->nullable();
            $table->string('variant_name')->nullable();
            $table->decimal('prev_quantity', 15, 2)->default(0);
            $table->decimal('checked_quantity', 15, 2);
            $table->decimal('variance', 15, 2);
            $table->decimal('cost_price', 15, 2)->nullable();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_adjustment_lines');
    }
};
