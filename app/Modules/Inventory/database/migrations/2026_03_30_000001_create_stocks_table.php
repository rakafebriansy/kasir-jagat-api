<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stocks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('outlet_id')->constrained('outlets')->cascadeOnDelete();
            $table->foreignUuid('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignUuid('item_variant_id')->nullable()->constrained('item_variants')->nullOnDelete();
            $table->decimal('quantity', 15, 2)->default(0);
            $table->timestamps();

            // Index for faster lookups
            $table->index(['tenant_id', 'outlet_id', 'item_id', 'item_variant_id'], 'idx_stock_lookup');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stocks');
    }
};
