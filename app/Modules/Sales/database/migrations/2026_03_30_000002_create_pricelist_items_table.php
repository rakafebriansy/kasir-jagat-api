<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pricelist_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('pricelist_id')->constrained('pricelists')->cascadeOnDelete();
            $table->foreignUuid('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignUuid('item_variant_id')->nullable()->constrained('item_variants')->nullOnDelete();
            $table->decimal('price', 15, 2);
            $table->timestamps();

            $table->unique(['pricelist_id', 'item_id', 'item_variant_id'], 'unique_pricelist_item');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pricelist_items');
    }
};
