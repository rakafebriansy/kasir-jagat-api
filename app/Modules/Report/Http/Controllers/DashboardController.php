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
    private function applyBaseFilters($query, $tenantId, $outletId, $dateFrom, $dateTo, $tablePrefix = '')
    {
        $prefix = $tablePrefix ? $tablePrefix . '.' : '';
        $query->where($prefix . 'tenant_id', $tenantId);

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $query->where($prefix . 'outlet_id', $outletId);
        }
        if ($dateFrom) {
            $start = \Carbon\Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $query->where($prefix . 'created_at', '>=', $start);
        }
        if ($dateTo) {
            $end = \Carbon\Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $query->where($prefix . 'created_at', '<=', $end);
        }

        return $query;
    }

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
        $baseQuery = DB::table('sales_orders');
        $baseQuery = $this->applyBaseFilters($baseQuery, $tenantId, $outletId, $dateFrom, $dateTo);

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
            ->where('sales_orders.order_status', '!=', 'cancelled');
            
        $profitQuery = $this->applyBaseFilters($profitQuery, $tenantId, $outletId, $dateFrom, $dateTo, 'sales_orders');

        $profitData = $profitQuery->select([
                DB::raw('SUM(sales_order_lines.total_price) as total_sales'),
                DB::raw('SUM(sales_order_lines.quantity * sales_order_lines.cost_price) as total_cost')
            ])
            ->first();

        // 3. Best Selling Items
        $bestSellersQuery = DB::table('sales_order_lines')
            ->join('sales_orders', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.order_status', '!=', 'cancelled');
            
        $bestSellersQuery = $this->applyBaseFilters($bestSellersQuery, $tenantId, $outletId, $dateFrom, $dateTo, 'sales_orders');

        $bestSellers = $bestSellersQuery->select('sales_order_lines.item_name as name', DB::raw('SUM(sales_order_lines.quantity) as total_qty'))
            ->groupBy('sales_order_lines.item_id', 'sales_order_lines.item_name')
            ->orderBy('total_qty', 'desc')
            ->limit(5)
            ->get();

        // 4. Receivables/Payables Aging (Outlet-aware)
        $receivableQuery = DB::table('account_receivables')
            ->where('account_receivables.status', '!=', 'paid');
        $receivableQuery = $this->applyBaseFilters($receivableQuery, $tenantId, $outletId, null, null, 'account_receivables');
        $receivableTotal = $receivableQuery->sum('account_receivables.amount_due');

        $payableQuery = DB::table('account_payables')
            ->where('account_payables.status', '!=', 'paid');
        $payableQuery = $this->applyBaseFilters($payableQuery, $tenantId, $outletId, null, null, 'account_payables');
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

        $baseQuery = DB::table('sales_orders');
        $baseQuery = $this->applyBaseFilters($baseQuery, $tenantId, $outletId, $startDate, $endDate);

        // Summary
        $summary = (clone $baseQuery)->select([
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN 1 ELSE 0 END), 0) as successful_transactions"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END), 0) as cancelled_transactions"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) as total_amount"),
            DB::raw("COALESCE(SUM(CASE WHEN order_status != 'cancelled' THEN gross_profit ELSE 0 END), 0) as gross_profit"),
        ])->first();

        $driver = DB::getDriverName();
        $isMysql = in_array($driver, ['mysql', 'mariadb']);

        // Group expression sesuai granularity (Supports both MySQL/MariaDB and PostgreSQL)
        $groupExpr = match ($granularity) {
            'daily' => $isMysql ? "DATE(created_at)" : "created_at::date",
            'weekly' => $isMysql ? "DATE_FORMAT(created_at, '%Y-%u')" : "TO_CHAR(created_at, 'IYYY-IW')", // ISO Year and Week
            'monthly' => $isMysql ? "DATE_FORMAT(created_at, '%Y-%m')" : "TO_CHAR(created_at, 'YYYY-MM')",
            'yearly' => $isMysql ? "DATE_FORMAT(created_at, '%Y')" : "TO_CHAR(created_at, 'YYYY')",
            default => $isMysql ? "DATE(created_at)" : "created_at::date",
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
        
        // Eager load transactions for daily granularity to prevent N+1 query
        $allTransactions = collect();
        if ($granularity === 'daily') {
            $dateLabelExpr = $isMysql ? "DATE(created_at) as date_label" : "created_at::date as date_label";
            $txQuery = (clone $baseQuery)->where('order_status', '!=', 'cancelled')
                ->select('id', 'order_number', 'created_at', 'total_amount', 'gross_profit', DB::raw($dateLabelExpr))
                ->orderBy('created_at', 'desc');
            $allTransactions = $txQuery->get()->groupBy('date_label');
        }

        $detailsMapped = $details->map(function ($d) use ($granularity, $allTransactions) {
            $result = [
                'label' => $d->label,
                'transaction_count' => (int) $d->transaction_count,
                'total_amount' => (float) $d->total_amount,
                'gross_profit' => (float) $d->gross_profit,
                'transactions' => null,
            ];
            if ($granularity === 'daily') {
                $dayTransactions = $allTransactions->get($d->label, collect());
                $result['transactions'] = $dayTransactions->map(function($tx) {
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
            ->where('sales_orders.order_status', '!=', 'cancelled');
        $bestSellers = $this->applyBaseFilters($bestSellers, $tenantId, $outletId, $startDate, $endDate, 'sales_orders');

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
