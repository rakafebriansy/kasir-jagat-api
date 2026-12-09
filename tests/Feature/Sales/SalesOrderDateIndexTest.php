<?php

namespace Tests\Feature\Sales;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class SalesOrderDateIndexTest extends TestCase
{
    use RefreshDatabase;

    public function test_sales_orders_has_composite_created_at_indexes_for_outlet_and_tenant(): void
    {
        $indexes = collect(Schema::getIndexes('sales_orders'));

        $outletCreatedIndex = $indexes->firstWhere('name', 'sales_orders_outlet_created_at_index');
        $tenantCreatedIndex = $indexes->firstWhere('name', 'sales_orders_tenant_created_at_index');

        $this->assertNotNull($outletCreatedIndex);
        $this->assertSame(['outlet_id', 'created_at'], $outletCreatedIndex['columns']);

        $this->assertNotNull($tenantCreatedIndex);
        $this->assertSame(['tenant_id', 'created_at'], $tenantCreatedIndex['columns']);
    }
}
