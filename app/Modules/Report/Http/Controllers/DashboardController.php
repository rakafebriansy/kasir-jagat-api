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
        $outletId = $request->query('outlet_id');

        // Base query for Sales Orders (shared across metrics)
        $baseQuery = DB::table('sales_orders')
            ->where('tenant_id', $tenantId);

        if ($outletId) {
            $baseQuery->where('outlet_id', $outletId);
        }

        if ($dateFrom) {
            $start = \Carbon\Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $baseQuery->where('created_at', '>=', $start);
        }
        if ($dateTo) {
            $end = \Carbon\Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $baseQuery->where('created_at', '<=', $end);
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
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($outletId) {
            $profitQuery->where('sales_orders.outlet_id', $outletId);
        }
        if ($dateFrom) {
            $start = \Carbon\Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $profitQuery->where('sales_orders.created_at', '>=', $start);
        }
        if ($dateTo) {
            $end = \Carbon\Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $profitQuery->where('sales_orders.created_at', '<=', $end);
        }

        $profitData = $profitQuery->select([
                DB::raw('SUM(sales_order_lines.total_price) as total_sales'),
                DB::raw('SUM(sales_order_lines.quantity * sales_order_lines.cost_price) as total_cost')
            ])
            ->first();

        // 3. Best Selling Items
        $bestSellersQuery = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($outletId) {
            $bestSellersQuery->where('sales_orders.outlet_id', $outletId);
        }
        if ($dateFrom) {
            $start = \Carbon\Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $bestSellersQuery->where('sales_orders.created_at', '>=', $start);
        }
        if ($dateTo) {
            $end = \Carbon\Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $bestSellersQuery->where('sales_orders.created_at', '<=', $end);
        }

        $bestSellers = $bestSellersQuery->select('sales_order_lines.item_name as name', DB::raw('SUM(sales_order_lines.quantity) as total_qty'))
            ->groupBy('sales_order_lines.item_id', 'sales_order_lines.item_name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        // 4. Receivables/Payables Aging (Outlet-aware)
        $receivableQuery = DB::table('account_receivables')
            ->where('account_receivables.tenant_id', $tenantId)
            ->where('account_receivables.status', '!=', 'paid');

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $receivableQuery->where('account_receivables.outlet_id', $outletId);
        }
        $receivableTotal = $receivableQuery->sum('account_receivables.amount_due');

        $payableQuery = DB::table('account_payables')
            ->where('account_payables.tenant_id', $tenantId)
            ->where('account_payables.status', '!=', 'paid');

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $payableQuery->where('account_payables.outlet_id', $outletId);
        }
        $payableTotal = $payableQuery->sum('account_payables.amount_due');

        return response()->json([
            'message' => 'Ringkasan dashboard berhasil dimuat.',
            'data' => [
                'omzet' => (float)$omzet,
                'successful_transactions' => (int)$successfulTransactions,
                'cancelled_transactions' => (int)$cancelledTransactions,
                'total_receivables' => (float)$receivableTotal,
                'total_payables' => (float)$payableTotal,
                'gross_profit' => (float)(($profitData->total_sales ?? 0) - ($profitData->total_cost ?? 0)),
                'best_sellers' => $bestSellers,
            ]
        ]);
    }
    public function salesReport(Request $request)
    {
        $tenantId = auth()->user()->tenant_id;
        $granularity = $request->query('granularity', 'daily');
        $startDate = $request->query('start_date');
        $endDate = $request->query('end_date');
        $outletId = $request->query('outlet_id');

        $baseQuery = DB::table('sales_orders')->where('tenant_id', $tenantId);
        if ($outletId) $baseQuery->where('outlet_id', $outletId);
        if ($startDate) {
            $baseQuery->where('created_at', '>=', \Carbon\Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay());
        }
        if ($endDate) {
            $baseQuery->where('created_at', '<=', \Carbon\Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay());
        }

        // Summary
        $summary = (clone $baseQuery)->select([
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN 1 ELSE 0 END), 0) as successful_transactions"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_transactions"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) as total_amount"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN gross_profit ELSE 0 END), 0) as gross_profit"),
        ])->first();

        // Group expression sesuai granularity (PostgreSQL version)
        $groupExpr = match ($granularity) {
            'daily' => "created_at::date",
            'weekly' => "TO_CHAR(created_at, 'IYYY-IW')", // ISO Year and Week (e.g., "2026-19")
            'monthly' => "TO_CHAR(created_at, 'YYYY-MM')",
            'yearly' => "TO_CHAR(created_at, 'YYYY')",
            default => "created_at::date",
        };

        $details = (clone $baseQuery)->where('order_status', '!=', 'cancelled')
            ->select([
                DB::raw("$groupExpr as label"),
                DB::raw("COUNT(*) as transaction_count"),
                DB::raw("COALESCE(SUM(total_amount), 0) as total_amount"),
                DB::raw("COALESCE(SUM(gross_profit), 0) as gross_profit"),
            ])
            ->groupBy('label')->orderBy('label', 'desc')->get();

        $chartRaw = $details->sortBy('label')->values()->map(fn($d) => [
            'label' => $d->label, 
            'total_amount' => (float) $d->total_amount, 
            'gross_profit' => (float) $d->gross_profit,
        ]);

        $chartData = [];
        if ($startDate && $endDate && $granularity !== 'all_time') {
            $start = \Carbon\Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay();
            $end = \Carbon\Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay();
            
            $curr = $start->copy();
            $addedLabels = []; // to prevent duplicates in weekly if months don't align perfectly

            while ($curr->lte($end)) {
                if ($granularity === 'daily') {
                    $label = $curr->format('Y-m-d');
                    $displayLabel = $curr->format('m-d');
                    $curr->addDay();
                } elseif ($granularity === 'weekly') {
                    $label = $curr->format('o') . '-' . str_pad($curr->isoWeek(), 2, '0', STR_PAD_LEFT); 
                    $displayLabel = 'Minggu ' . $curr->weekOfMonth;
                    $curr->addWeek();
                } elseif ($granularity === 'monthly') {
                    $label = $curr->format('Y-m');
                    $displayLabel = $curr->format('m-y');
                    $curr->addMonth();
                } elseif ($granularity === 'yearly') {
                    $label = $curr->format('Y');
                    $displayLabel = $label;
                    $curr->addYear();
                } else {
                    $label = $curr->format('Y-m-d');
                    $displayLabel = $curr->format('m-d');
                    $curr->addDay();
                }

                if (!in_array($label, $addedLabels)) {
                    $found = $chartRaw->firstWhere('label', $label);
                    $chartData[] = [
                        'label' => $displayLabel, // Use displayLabel for chart
                        'total_amount' => $found ? (float)$found['total_amount'] : 0.0,
                        'gross_profit' => $found ? (float)$found['gross_profit'] : 0.0,
                    ];
                    $addedLabels[] = $label;
                }
            }
        } else {
            $chartData = $chartRaw->values()->toArray();
        }

        $detailsMapped = $details->map(function ($d) use ($granularity, $tenantId, $outletId) {
            $result = [
                'label' => $d->label,
                'transaction_count' => (int) $d->transaction_count,
                'total_amount' => (float) $d->total_amount,
                'gross_profit' => (float) $d->gross_profit,
                'transactions' => null,
            ];
            if ($granularity === 'daily') {
                $txQuery = DB::table('sales_orders')
                    ->where('tenant_id', $tenantId)->where('order_status', '!=', 'cancelled')
                    ->whereDate('created_at', $d->label)
                    ->select('id', 'order_number', 'created_at', 'total_amount', 'gross_profit')
                    ->orderBy('created_at', 'desc');
                if ($outletId) $txQuery->where('outlet_id', $outletId);
                
                $result['transactions'] = $txQuery->get()->map(function($tx) {
                    return [
                        'id' => $tx->id,
                        'order_number' => $tx->order_number,
                        'created_at' => $tx->created_at,
                        'total_amount' => (float) $tx->total_amount,
                        'gross_profit' => (float) $tx->gross_profit,
                    ];
                });
            }
            return $result;
        });

        // Best Sellers
        $bestSellers = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_orders.id', '=', 'sales_order_lines.sales_order_id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');
        if ($outletId) $bestSellers->where('sales_orders.outlet_id', $outletId);
        if ($startDate) $bestSellers->where('sales_orders.created_at', '>=', \Carbon\Carbon::parse($startDate, 'Asia/Jakarta')->startOfDay());
        if ($endDate) $bestSellers->where('sales_orders.created_at', '<=', \Carbon\Carbon::parse($endDate, 'Asia/Jakarta')->endOfDay());

        $bestSellers = $bestSellers->select(
                DB::raw("COALESCE(item_name, 'Unknown Item') as item_name"), 
                DB::raw('SUM(quantity) as total_qty')
            )
            ->groupBy('item_name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get()->map(function($item) {
                return [
                    'item_name' => $item->item_name,
                    'total_qty' => (float) $item->total_qty,
                ];
            });

        return response()->json([
            'message' => 'Laporan penjualan berhasil dimuat.',
            'data' => [
                'summary' => [
                    'successful_transactions' => (int) $summary->successful_transactions,
                    'cancelled_transactions' => (int) $summary->cancelled_transactions,
                    'total_amount' => (float) $summary->total_amount,
                    'gross_profit' => (float) $summary->gross_profit,
                ],
                'chart' => $chartData,
                'details' => $detailsMapped->values(),
                'best_sellers' => $bestSellers,
            ]
        ]);
    }
}
