<?php
require 'vendor/autoload.php';
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Modules\MasterData\Models\Item;
use App\Modules\MasterData\Models\ItemVariant;
use Illuminate\Http\Request;
use App\Modules\MasterData\Http\Controllers\ItemController;

$item = Item::first();
$variant = ItemVariant::where('item_id', $item->id)->first();
echo "Current DB price_tiers (raw JSON): " . json_encode($variant->getAttributes()['price_tiers']) . "\n";
echo "Current decoded price_tiers: " . json_encode($variant->price_tiers) . "\n";

$payload = [
    'name' => $item->name,
    'selling_price' => $item->selling_price,
    'cost_price' => $item->cost_price,
    'uom_id' => $item->uom_id,
    'variants' => [
        [
            'id' => $variant->id,
            'name' => $variant->name,
            'price_tiers' => [
                [
                    'tier_qty' => 1,
                    'tier_price' => 8888
                ]
            ]
        ]
    ]
];

$request = Request::create("/api/master-data/items/{$item->id}", 'PUT', $payload);
$user = \App\Models\User::first();
$request->setUserResolver(function () use ($user) { return $user; });
auth()->login($user);

$controller = new ItemController();
$response = $controller->update($request, $item->id);

$variant->refresh();
echo "Updated DB price_tiers (raw JSON): " . json_encode($variant->getAttributes()['price_tiers']) . "\n";
echo "Updated decoded price_tiers: " . json_encode($variant->price_tiers) . "\n";
