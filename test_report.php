<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$user = \DB::table('users')->first();
$tenantId = $user->tenant_id;

$baseQuery = \DB::table('sales_orders')->where('tenant_id', $tenantId);

$groupExpr = "created_at::date";
$details = (clone $baseQuery)->where('order_status', '!=', 'cancelled')
    ->select([
        \DB::raw("$groupExpr as label"),
        \DB::raw("COUNT(*) as transaction_count"),
        \DB::raw("COALESCE(SUM(total_amount), 0) as total_amount"),
        \DB::raw("COALESCE(SUM(gross_profit), 0) as gross_profit"),
    ])
    ->groupBy('label')->orderBy('label', 'desc')->get();

echo "Details:\n";
print_r($details->toArray());

$chartRaw = $details->sortBy('label')->values()->map(fn($d) => [
    'label' => $d->label, 
    'total_amount' => (float) $d->total_amount, 
    'gross_profit' => (float) $d->gross_profit,
]);

echo "\nChartRaw:\n";
print_r($chartRaw->toArray());
