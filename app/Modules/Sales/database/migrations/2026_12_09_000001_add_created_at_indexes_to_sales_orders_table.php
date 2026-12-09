<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales_orders', function (Blueprint $table) {
            $table->index(['outlet_id', 'created_at'], 'sales_orders_outlet_created_at_index');
            $table->index(['tenant_id', 'created_at'], 'sales_orders_tenant_created_at_index');
        });
    }

    public function down(): void
    {
        // MySQL may have dropped the implicit foreign key indexes once the composite
        // indexes could enforce them; restore single-column indexes first.
        foreach (['outlet_id', 'tenant_id'] as $column) {
            if (! Schema::hasIndex('sales_orders', [$column])) {
                Schema::table('sales_orders', fn (Blueprint $table) => $table->index($column));
            }
        }

        Schema::table('sales_orders', function (Blueprint $table) {
            $table->dropIndex('sales_orders_outlet_created_at_index');
            $table->dropIndex('sales_orders_tenant_created_at_index');
        });
    }
};
