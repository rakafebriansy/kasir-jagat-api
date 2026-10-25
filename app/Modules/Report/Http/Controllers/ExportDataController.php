<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ExportDataController extends Controller
{
    public function itemSales(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->query('start_date') ?? $request->query('date_from');
        $dateTo = $request->query('end_date') ?? $request->query('date_to');
        $outletId = $request->query('outlet_id');

        $query = DB::table('sales_orders')
            ->join('sales_order_lines', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->leftJoin('items', 'items.id', '=', 'sales_order_lines.item_id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $query->where('sales_orders.outlet_id', $outletId);
        }

        if ($dateFrom) {
            $start = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $query->where('sales_orders.created_at', '>=', $start);
        }

        if ($dateTo) {
            $end = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $query->where('sales_orders.created_at', '<=', $end);
        }

        $results = $query->select([
            DB::raw("COALESCE(sales_order_lines.item_name, 'Tanpa Nama') as name"),
            DB::raw("COALESCE(items.sku, '') as code"),
            DB::raw("SUM(sales_order_lines.quantity) as total_qty"),
            DB::raw("SUM(sales_order_lines.total_price) as total_revenue"),
            DB::raw("SUM(sales_order_lines.total_price - (sales_order_lines.quantity * COALESCE(sales_order_lines.cost_price, 0))) as total_profit"),
        ])
            ->groupBy('sales_order_lines.item_id', 'sales_order_lines.item_name', 'items.sku')
            ->orderBy('total_qty', 'desc')
            ->get()
            ->map(function ($row) {
                return [
                    'name' => (string) $row->name,
                    'code' => (string) $row->code,
                    'total_qty' => (int) round($row->total_qty ?? 0),
                    'total_revenue' => (float) $row->total_revenue,
                    'total_profit' => (float) $row->total_profit,
                ];
            });

        return response()->json([
            'message' => 'Laporan penjualan per barang berhasil dimuat.',
            'data' => $results,
        ]);
    }

    public function stockMovement(Request $request): JsonResponse
    {
        $tenantId = auth()->user()->tenant_id;
        $dateFrom = $request->query('start_date') ?? $request->query('date_from');
        $dateTo = $request->query('end_date') ?? $request->query('date_to');
        $outletId = $request->query('outlet_id');

        $inboundQuery = DB::table('stock_inbounds')
            ->join('stock_inbound_lines', 'stock_inbound_lines.stock_inbound_id', '=', 'stock_inbounds.id')
            ->where('stock_inbounds.tenant_id', $tenantId);

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $inboundQuery->where('stock_inbounds.outlet_id', $outletId);
        }

        if ($dateFrom) {
            $start = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $inboundQuery->where('stock_inbounds.inbound_date', '>=', $start);
        }

        if ($dateTo) {
            $end = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $inboundQuery->where('stock_inbounds.inbound_date', '<=', $end);
        }

        $inboundSub = $inboundQuery->select([
            'stock_inbound_lines.item_id',
            'stock_inbound_lines.item_name',
            DB::raw('SUM(stock_inbound_lines.quantity) as masuk'),
            DB::raw('0 as keluar'),
        ])->groupBy('stock_inbound_lines.item_id', 'stock_inbound_lines.item_name');

        $salesQuery = DB::table('sales_orders')
            ->join('sales_order_lines', 'sales_order_lines.sales_order_id', '=', 'sales_orders.id')
            ->where('sales_orders.tenant_id', $tenantId)
            ->where('sales_orders.order_status', '!=', 'cancelled');

        if ($outletId && $outletId !== 'null' && $outletId !== 'undefined') {
            $salesQuery->where('sales_orders.outlet_id', $outletId);
        }

        if ($dateFrom) {
            $start = Carbon::parse($dateFrom, 'Asia/Jakarta')->startOfDay();
            $salesQuery->where('sales_orders.created_at', '>=', $start);
        }

        if ($dateTo) {
            $end = Carbon::parse($dateTo, 'Asia/Jakarta')->endOfDay();
            $salesQuery->where('sales_orders.created_at', '<=', $end);
        }

        $salesSub = $salesQuery->select([
            'sales_order_lines.item_id',
            'sales_order_lines.item_name',
            DB::raw('0 as masuk'),
            DB::raw('SUM(sales_order_lines.quantity) as keluar'),
        ])->groupBy('sales_order_lines.item_id', 'sales_order_lines.item_name');

        $unionQuery = $inboundSub->unionAll($salesSub);

        $results = DB::query()
            ->fromSub($unionQuery, 'movement')
            ->leftJoin('items', 'items.id', '=', 'movement.item_id')
            ->select([
                DB::raw("COALESCE(movement.item_name, 'Tanpa Nama') as item_name"),
                DB::raw("COALESCE(items.sku, '') as item_code"),
                DB::raw("SUM(movement.masuk) as masuk"),
                DB::raw("SUM(movement.keluar) as keluar"),
            ])
            ->groupBy('movement.item_id', 'movement.item_name', 'items.sku')
            ->orderByRaw('(SUM(movement.masuk) + SUM(movement.keluar)) DESC')
            ->get()
            ->map(function ($row) {
                return [
                    'item_name' => (string) $row->item_name,
                    'item_code' => (string) $row->item_code,
                    'masuk' => (int) round($row->masuk ?? 0),
                    'keluar' => (int) round($row->keluar ?? 0),
                ];
            });

        return response()->json([
            'message' => 'Laporan arus stok berhasil dimuat.',
            'data' => $results,
        ]);
    }
}
