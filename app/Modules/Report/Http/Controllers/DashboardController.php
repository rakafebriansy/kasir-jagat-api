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
        $dateFrom = $request->query('start_date') ?? $request->query('date_from');
        $dateTo = $request->query('end_date') ?? $request->query('date_to');

        // Base query for Sales Orders (shared across metrics)
        $baseQuery = DB::table('sales_orders')
            ->where('tenant_id', $tenantId);

        if ($dateFrom && $dateTo) {
            $baseQuery->whereBetween('date', [$dateFrom, $dateTo]);
        }

        // 1. Total Revenue & Transactions
        $summary = (clone $baseQuery)
            ->select([
                DB::raw("SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END) as total_revenue"),
                DB::raw("SUM(CASE WHEN order_status != 'cancelled' THEN 1 ELSE 0 END) as successful_transactions"),
                DB::raw("SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) as cancelled_transactions")
            ])
            ->first();

        $omzet = $summary->total_revenue ?? 0;
        $successfulTransactions = $summary->successful_transactions ?? 0;
        $cancelledTransactions = $summary->cancelled_transactions ?? 0;

        // 2. Gross Profit Logic
        $profitQuery = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('stock_inbound_lines', 'sales_order_lines.item_id', '=', 'stock_inbound_lines.item_id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($dateFrom && $dateTo) {
            $profitQuery->whereBetween('sales_orders.date', [$dateFrom, $dateTo]);
        }

        $profitData = $profitQuery->select([
                DB::raw('SUM(sales_order_lines.total_price) as total_sales'),
                DB::raw('SUM(sales_order_lines.quantity * COALESCE(stock_inbound_lines.cost_price, 0)) as total_cost')
            ])
            ->first();

        // 3. Best Selling Items
        $bestSellersQuery = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->join('items', 'sales_order_lines.item_id', '=', 'items.id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($dateFrom && $dateTo) {
            $bestSellersQuery->whereBetween('sales_orders.date', [$dateFrom, $dateTo]);
        }

        $bestSellers = $bestSellersQuery->select('items.name', DB::raw('SUM(sales_order_lines.quantity) as total_qty'))
            ->groupBy('items.id', 'items.name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        // 4. Receivables/Payables Aging (Always current balance, not usually date-filtered)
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
                'omzet' => (float)$omzet,
                'successful_transactions' => (int)$successfulTransactions,
                'cancelled_transactions' => (int)$cancelledTransactions,
                'total_receivables' => (float)$receivableTotal,
                'total_payables' => (float)$payableTotal,
                'gross_profit' => (float)($profitData->total_sales - $profitData->total_cost),
                'best_sellers' => $bestSellers,
            ]
        ]);
    }
}
