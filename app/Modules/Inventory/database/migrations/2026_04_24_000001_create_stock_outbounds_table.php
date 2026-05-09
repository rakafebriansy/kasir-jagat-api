<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_outbounds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignUuid('outlet_id')->constrained('outlets')->restrictOnDelete();
            $table->foreignUuid('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('reference_number')->index();
            $table->date('outbound_date');
            $table->string('type')->default('sale'); // sale, adjustment, etc
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_outbound_lines', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('stock_outbound_id')->constrained('stock_outbounds')->cascadeOnDelete();
            $table->uuid('item_id')->index(); // Removed FK to preserve history
            $table->uuid('item_variant_id')->nullable()->index();
            $table->string('item_name')->nullable();
            $table->string('variant_name')->nullable();
            $table->decimal('quantity', 15, 2);
            $table->decimal('price_unit', 15, 2)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_outbound_lines');
        Schema::dropIfExists('stock_outbounds');
    }
};
