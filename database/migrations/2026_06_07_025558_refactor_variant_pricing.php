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
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropForeign(['pricelist_id']);
            $table->dropColumn('pricelist_id');
        });

        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['pricelist_id']);
            $table->dropColumn('pricelist_id');
        });

        Schema::dropIfExists('pricelist_items');
        Schema::dropIfExists('pricelists');

        Schema::table('item_variants', function (Blueprint $table) {
            $table->dropColumn('selling_price');
            $table->json('price_tiers')->nullable()->after('name');
        });
    }

    public function down(): void
    {
        // Reverting this complex refactor is out of scope.
        // It would require re-creating the tables and restoring lost data.
    }
};
