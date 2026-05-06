<!DOCTYPE html>
<html>
<head>
    <title>Laporan Ringkasan Penjualan</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2 f2 f2; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: right; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Laporan Ringkasan Penjualan</h2>
        <p>Periode: {{ $date_from }} s/d {{ $date_to }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>No Pesanan</th>
                <th>Tanggal</th>
                <th>Pelanggan</th>
                <th>Subtotal</th>
                <th>Diskon</th>
                <th>Total</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @php $grandTotal = 0; @endphp
            @foreach($data as $index => $item)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $item->order_number }}</td>
                    <td>{{ \Carbon\Carbon::parse($item->created_at)->format('d/m/Y H:i') }}</td>
                    <td>{{ $item->customer?->name ?? 'Umum' }}</td>
                    <td>{{ number_format($item->subtotal, 0, ',', '.') }}</td>
                    <td>{{ number_format($item->discount_amount, 0, ',', '.') }}</td>
                    <td>{{ number_format($item->total_amount, 0, ',', '.') }}</td>
                    <td>{{ ucfirst($item->order_status) }}</td>
                </tr>
                @php $grandTotal += $item->total_amount; @endphp
            @endforeach
        </tbody>
        <tfoot>
            <tr>
                <th colspan="6" style="text-align: right;">Total Keseluruhan</th>
                <th colspan="2">{{ number_format($grandTotal, 0, ',', '.') }}</th>
            </tr>
        </tfoot>
    </table>

    <div class="footer">
        Dicetak pada: {{ now()->timezone('Asia/Jakarta')->format('d/m/Y H:i:s') }}
    </div>
</body>
</html>
