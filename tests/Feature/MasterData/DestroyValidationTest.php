<?php

namespace Tests\Feature\MasterData;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Uom;
use App\Modules\MasterData\Models\Category;
use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class DestroyValidationTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->tenant = Tenant::create([
            'name' => 'Test Tenant',
            'is_active' => true
        ]);

        $this->user = User::factory()->create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => bcrypt('password'),
            'role' => 'tenant'
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_cannot_delete_uom_used_by_item_variant()
    {
        $uom = Uom::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Box',
            'is_active' => true
        ]);

        $item = Item::create([
            'tenant_id' => $this->tenant->id,
            'uom_id' => $uom->id,
            'name' => 'Test Item',
            'cost_price' => 800,
            'selling_price' => 1000
        ]);

        ItemVariant::create([
            'item_id' => $item->id,
            'uom_id' => $uom->id,
            'sku' => 'TEST-SKU',
            'name' => 'Default',
            'cost_price' => 800,
            'price_tiers' => [
                ['tier_qty' => 1, 'tier_price' => 1000]
            ]
        ]);

        $response = $this->deleteJson("/api/master-data/uoms/{$uom->id}");
        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Satuan ini tidak bisa dihapus karena masih digunakan oleh satu atau beberapa produk.'
            ]);
    }

    public function test_cannot_delete_category_used_by_item()
    {
        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Food',
            'slug' => 'food'
        ]);

        Item::create([
            'tenant_id' => $this->tenant->id,
            'category_id' => $category->id,
            'name' => 'Pizza',
            'cost_price' => 40000,
            'selling_price' => 50000
        ]);

        $response = $this->deleteJson("/api/master-data/categories/{$category->id}");

        $response->assertStatus(422)
            ->assertJson([
                'message' => 'Kategori ini tidak bisa dihapus karena masih digunakan oleh satu atau beberapa produk.'
            ]);
    }
}
