<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->json('additional_charges')->nullable()->after('discount_amount');
        });

        Schema::table('sales_order_lines', function (Blueprint $table) {
            $table->decimal('cost_price', 15, 2)->default(0)->after('price_unit');
        });
    }

    public function down(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropColumn('additional_charges');
        });

        Schema::table('sales_order_lines', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });
    }
};
