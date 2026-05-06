<?php

namespace App\Modules\Report\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Sales\Models\SalesOrder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use OpenApi\Annotations as OA;

class InvoiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/report/invoices/{id}/print-data",
     *     summary="Get structured JSON for thermal printing",
     *     description="Returns a lightweight JSON for Flutter clients to print receipts directly.",
     *     tags={"Report - Invoicing"},
     *     security={{"bearerAuth": {}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="string", format="uuid")),
     *     @OA\Response(response="200", description="Successful")
     * )
     */
    public function getPrintData($id)
    {
        $tenantId = auth()->user()->tenant_id;

        // Use DB table for performance as per fundamental.json
        $order = DB::table('sales_orders')
            ->join('outlets', 'sales_orders.outlet_id', '=', 'outlets.id')
            ->leftJoin('customers', 'sales_orders.customer_id', '=', 'customers.id')
            ->where('sales_orders.id', $id)
            ->where('sales_orders.tenant_id', $tenantId)
            ->select([
                'sales_orders.*',
                'outlets.name as outlet_name',
                'outlets.address as outlet_address',
                'customers.name as customer_name'
            ])
            ->first();

        if (!$order) {
            return response()->json(['message' => 'Invoice tidak ditemukan.'], 404);
        }

        $items = DB::table('sales_order_lines')
            ->join('items', 'sales_order_lines.item_id', '=', 'items.id')
            ->leftJoin('item_variants', 'sales_order_lines.item_variant_id', '=', 'item_variants.id')
            ->where('sales_order_lines.sales_order_id', $id)
            ->select([
                'items.name',
                'item_variants.name as variant_name',
                'sales_order_lines.quantity',
                'sales_order_lines.price_unit',
                'sales_order_lines.discount_amount',
                'sales_order_lines.total_price'
            ])
            ->get();

        $payments = DB::table('payments')
            ->where('sales_order_id', $id)
            ->select(['payment_method', 'amount', 'payment_date'])
            ->get();

        return response()->json([
            'message' => 'Data cetak struk berhasil dimuat.',
            'data' => [
                'header' => [
                    'outlet_name' => $order->outlet_name,
                    'outlet_address' => $order->outlet_address,
                    'order_number' => $order->order_number,
                    'date' => $order->created_at,
                    'customer' => $order->customer_name ?? 'Umum',
                    'additional_charges' => json_decode($order->additional_charges ?? '[]'),
                ],
                'items' => $items->map(function($item) {
                    return [
                        'display_name' => $item->name . ($item->variant_name ? " ({$item->variant_name})" : ""),
                        'qty' => $item->quantity,
                        'price' => (float)$item->price_unit,
                        'discount' => (float)$item->discount_amount,
                        'subtotal' => (float)$item->total_price,
                    ];
                }),
                'totals' => [
                    'subtotal' => (float)$order->subtotal,
                    'discount' => (float)$order->discount_amount,
                    'grand_total' => (float)$order->total_amount,
                    'cash_amount' => (float)($order->cash_amount ?? 0),
                    'change_amount' => (float)($order->change_amount ?? 0),
                ],
                'payments' => $payments,
                'footer' => 'Terima kasih atas kunjungan Anda!'
            ]
        ]);
    }
}
