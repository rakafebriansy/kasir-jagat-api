<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

class DashboardController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/report/dashboard/summary",
     *     summary="Get financial dashboard summary",
     *     tags={"Report - Analytics"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Response(response="200", description="Summary Data")
     * )
     */
    public function summary(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->query('date_from', now()->startOfMonth());
        $dateTo = $request->query('date_to', now()->endOfMonth());

        $omzet = DB::table('sales_orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->where('order_status', '!=', 'cancelled')
            ->sum('total_amount');

        // 1.1 Total Transactions
        $totalTransactions = DB::table('sales_orders')
            ->where('tenant_id', $tenantId)
            ->whereBetween('date', [$dateFrom, $dateTo])
            ->where('order_status', '!=', 'cancelled')
            ->count();

        // 2. Gross Profit & Average COGS Logic
        // We calculate Profit by (Sales Price - average cost_price from stock_inbounds)
        // For simplicity in this simplified retail, we join with inbounds average
        $profitData = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('stock_inbound_lines', function($join) {
                $join->on('sales_order_lines.item_id', '=', 'stock_inbound_lines.item_id');
                // This is a naive average, in real systems you'd use FIFO/Average
            })
            ->where('sales_orders.tenant_id', $tenantId)
            ->whereBetween('sales_orders.date', [$dateFrom, $dateTo])
            ->where('sales_orders.order_status', '!=', 'cancelled')
            ->select([
                DB::raw('SUM(sales_order_lines.total_price) as total_sales'),
                DB::raw('SUM(sales_order_lines.quantity * COALESCE(stock_inbound_lines.cost_price, 0)) as total_cost')
            ])
            ->first();

        // 3. Best Selling Items
        $bestSellers = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->join('items', 'sales_order_lines.item_id', '=', 'items.id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->whereBetween('sales_orders.date', [$dateFrom, $dateTo])
            ->where('sales_orders.order_status', '!=', 'cancelled')
            ->select('items.name', DB::raw('SUM(sales_order_lines.quantity) as total_qty'))
            ->groupBy('items.id', 'items.name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        // 4. Receivables/Payables Aging Summary
        $receivableTotal = DB::table('account_receivables')
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'paid')
            ->sum('amount_due');

        $payableTotal = DB::table('account_payables')
            ->where('tenant_id', $tenantId)
            ->where('status', '!=', 'paid')
            ->sum('amount_due');

        return response()->json([
            'message' => 'Ringkasan dashboard berhasil dimuat.',
            'data' => [
                'total_revenue' => (float)$omzet,
                'total_transactions' => (int)$totalTransactions,
                'total_receivables' => (float)$receivableTotal,
                'total_payables' => (float)$payableTotal,
                'gross_profit' => (float)($profitData->total_sales - $profitData->total_cost),
                'best_sellers' => $bestSellers,
            ]
        ]);
    }
}
