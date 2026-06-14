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

        // 1. Tambahkan kolom price_tiers terlebih dahulu
        Schema::table('item_variants', function (Blueprint $table) {
            $table->json('price_tiers')->nullable()->after('name');
        });

        // 2. Migrasi data selling_price ke dalam format JSON price_tiers
        \Illuminate\Support\Facades\DB::statement("
            UPDATE item_variants 
            SET price_tiers = JSON_ARRAY(JSON_OBJECT('tier_qty', 1, 'tier_price', selling_price))
            WHERE selling_price IS NOT NULL AND selling_price > 0
        ");

        // 3. Drop kolom lama
        Schema::table('item_variants', function (Blueprint $table) {
            $table->dropColumn('selling_price');
        });
    }

    public function down(): void
    {
        // Reverting this complex refactor is out of scope.
        // It would require re-creating the tables and restoring lost data.
    }
};
