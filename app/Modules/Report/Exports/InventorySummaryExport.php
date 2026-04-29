<?php

namespace App\Modules\Report\Exports;

use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class InventorySummaryExport implements FromCollection, WithHeadings, WithMapping
{
    public function __construct(protected $data) {}

    public function collection()
    {
        return $this->data;
    }

    public function headings(): array
    {
        return [
            'Outlet',
            'Item',
            'Varian',
            'SKU',
            'Stok Saat Ini',
        ];
    }

    public function map($stock): array
    {
        return [
            $stock->outlet?->name ?? 'N/A',
            $stock->item?->name ?? 'N/A',
            $stock->variant?->name ?? '-',
            $stock->item?->sku ?? '-',
            $stock->quantity,
        ];
    }
}
