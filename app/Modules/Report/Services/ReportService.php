<?php

namespace App\Modules\Report\Services;

use App\Modules\Report\Models\AccountPayable;
use App\Modules\Report\Models\AccountReceivable;
use Illuminate\Support\Facades\DB;

class ReportService
{
    /**
     * Record a new debt to a supplier from an inbound transaction.
     */
    public static function recordInboundDebt($inbound, $totalAmount, $amountPaid = 0, $dueDate = null)
    {
        if (!$inbound->supplier_id) return;

        AccountPayable::create([
            'tenant_id' => $inbound->tenant_id,
            'outlet_id' => $inbound->outlet_id,
            'supplier_id' => $inbound->supplier_id,
            'source_type' => 'inbound',
            'source_id' => $inbound->id,
            'reference_number' => $inbound->reference_number,
            'total_amount' => $totalAmount,
            'amount_due' => $totalAmount - $amountPaid,
            'status' => $amountPaid > 0 ? 'partial' : 'unpaid',
            'due_date' => $dueDate ? \Carbon\Carbon::parse($dueDate) : \Carbon\Carbon::parse($inbound->inbound_date)->addDays(30), // Default 30 days from transaction date
        ]);
    }

    /**
     * Record a new credit from a customer from a sales order.
     */
    public static function recordSalesCredit($order, $dueDate = null)
    {
        if (!$order->customer_id || $order->payment_status === 'paid') return;

        // Hitung amount_paid dari payments
        $amountPaid = $order->payments()->sum('amount') ?? 0;

        AccountReceivable::create([
            'tenant_id' => $order->tenant_id,
            'outlet_id' => $order->outlet_id,
            'customer_id' => $order->customer_id,
            'source_type' => 'sales_order',
            'source_id' => $order->id,
            'reference_number' => $order->order_number,
            'total_amount' => $order->total_amount,
            'amount_due' => $order->total_amount - $amountPaid,
            'status' => $order->payment_status === 'partial' ? 'partial' : 'unpaid',
            'due_date' => $dueDate ? \Carbon\Carbon::parse($dueDate) : now()->addDays(14), // Default 14 days for retail credit
        ]);
    }
}
