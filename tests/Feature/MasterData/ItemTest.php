<?php

namespace Tests\Feature\MasterData;

use App\Models\User;
use App\Modules\Core\Models\Tenant;
use App\Modules\MasterData\Models\Uom;
use App\Modules\MasterData\Models\Category;
use App\Modules\MasterData\Models\Item;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Laravel\Sanctum\Sanctum;

class ItemTest extends TestCase
{
    use RefreshDatabase;

    protected $tenant;
    protected $user;
    protected $uom;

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

        $this->uom = Uom::create([
            'name' => 'Pcs',
            'tenant_id' => null,
            'is_active' => true
        ]);

        Sanctum::actingAs($this->user);
    }

    public function test_can_list_items()
    {
        $item = Item::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Test Item',
            'description' => 'Test Description'
        ]);

        $response = $this->getJson('/api/master-data/items');

        $response->assertStatus(200)
            ->assertJsonPath('data.0.name', 'Test Item');
    }

    public function test_can_create_item_with_variant()
    {
        $category = Category::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Electronics',
            'slug' => 'electronics'
        ]);

        $data = [
            'name' => 'New Laptop',
            'category_id' => $category->id,
            'description' => 'Powerful laptop',
            'uom_id' => $this->uom->id,
            'sku' => 'LAP-001',
            'cost_price' => 12000000,
            'selling_price' => 15000000,
            'attributes' => ['color' => 'silver']
        ];

        $response = $this->postJson('/api/master-data/items', $data);

        $response->assertStatus(201)
            ->assertJsonPath('message', 'Item berhasil ditambahkan.');

        $this->assertDatabaseHas('items', ['name' => 'New Laptop']);
        
        $item = \App\Modules\MasterData\Models\Item::where('name', 'New Laptop')->first();
        $this->assertDatabaseMissing('item_variants', [
            'item_id' => $item->id,
        ]);
    }

    public function test_cannot_access_other_tenant_items()
    {
        $otherTenant = Tenant::create(['name' => 'Other Tenant', 'is_active' => true]);
        $otherItem = Item::create([
            'tenant_id' => $otherTenant->id,
            'name' => 'Secret Item'
        ]);

        $response = $this->getJson('/api/master-data/items');

        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_validation_works_for_item_creation()
    {
        $response = $this->postJson('/api/master-data/items', []);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['name', 'uom_id', 'cost_price', 'selling_price']);
    }

    public function test_cannot_create_item_with_selling_price_below_cost_price()
    {
        $data = [
            'name' => 'Cheap Item',
            'description' => 'Test',
            'uom_id' => $this->uom->id,
            'sku' => 'CHEAP-001',
            'cost_price' => 10000,
            'selling_price' => 5000, // Below cost price!
        ];

        $response = $this->postJson('/api/master-data/items', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['selling_price'])
            ->assertJsonPath('errors.selling_price.0', 'Harga jual tidak boleh di bawah harga modal');
    }

    public function test_cannot_create_item_with_variant_selling_price_below_cost_price()
    {
        $data = [
            'name' => 'Laptop Variant',
            'description' => 'Test',
            'uom_id' => $this->uom->id,
            'sku' => 'LAPVAR-001',
            'cost_price' => 10000,
            'selling_price' => 15000,
            'variants' => [
                [
                    'name' => 'Low Spec',
                    'sku' => 'LAPVAR-001-LOW',
                    'price_tiers' => [
                        [
                            'tier_qty' => 1,
                            'tier_price' => 8000 // Below cost price!
                        ]
                    ]
                ]
            ]
        ];

        $response = $this->postJson('/api/master-data/items', $data);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['variants.0.price_tiers.0.tier_price'])
            ->assertJson([
                'errors' => [
                    'variants.0.price_tiers.0.tier_price' => [
                        'Harga tier varian tidak boleh di bawah harga modal'
                    ]
                ]
            ]);
    }

    public function test_cannot_update_item_with_selling_price_below_cost_price()
    {
        $item = Item::create([
            'tenant_id' => $this->tenant->id,
            'name' => 'Existing Item',
            'uom_id' => $this->uom->id,
            'sku' => 'EXIST-001',
            'cost_price' => 10000,
            'selling_price' => 15000,
        ]);

        $response = $this->putJson("/api/master-data/items/{$item->id}", [
            'selling_price' => 8000 // Below cost price!
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['selling_price'])
            ->assertJsonPath('errors.selling_price.0', 'Harga jual tidak boleh di bawah harga modal');
    }
}
