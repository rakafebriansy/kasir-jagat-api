<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->uuid('item_id')->index(); // Removed FK to preserve history
            $table->uuid('item_variant_id')->nullable()->index();
            $table->string('item_name')->nullable();
            $table->string('variant_name')->nullable();
            $table->decimal('quantity_change', 15, 2);
            $table->decimal('cost_price', 15, 2)->nullable()->after('quantity_change');
            $table->string('reference_type'); // 'inbound', 'adjustment', 'sale', etc.
            $table->uuid('reference_id');
            $table->timestamp('date');
            $table->timestamps();

            $table->index(['tenant_id', 'outlet_id', 'item_id', 'item_variant_id'], 'idx_history_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_histories');
    }
};
