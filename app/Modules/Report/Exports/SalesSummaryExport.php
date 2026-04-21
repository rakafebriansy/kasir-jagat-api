<?php

namespace App\Modules\Report\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class SalesSummaryExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected $data) {}

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'No Pesanan',
            'Tanggal',
            'Pelanggan',
            'Subtotal',
            'Diskon',
            'Total',
            'Status Pembayaran',
            'Status Pesanan',
        ];
    }

    public function map($item): array
    {
        return [
            $item->order_number,
            $item->date,
            $item->customer?->name ?? 'Umum',
            $item->subtotal,
            $item->discount_amount,
            $item->total_amount,
            $item->payment_status,
            $item->order_status,
        ];
    }
}
