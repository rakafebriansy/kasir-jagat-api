<!DOCTYPE html>
<html>
<head>
    <title>Laporan Ringkasan Stok</title>
    <style>
        body { font-family: sans-serif; font-size: 12px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
        th { background-color: #f2f2f2; }
        .header { text-align: center; margin-bottom: 20px; }
        .footer { position: fixed; bottom: 0; width: 100%; text-align: right; font-size: 10px; }
    </style>
</head>
<body>
    <div class="header">
        <h2>Laporan Ringkasan Stok</h2>
        <p>Dicetak pada: {{ now()->format('d/m/Y H:i:s') }}</p>
    </div>

    <table>
        <thead>
            <tr>
                <th>No</th>
                <th>Outlet</th>
                <th>Nama Item</th>
                <th>Varian</th>
                <th>SKU</th>
                <th>Stok Saat Ini</th>
            </tr>
        </thead>
        <tbody>
            @foreach($data as $index => $stock)
                <tr>
                    <td>{{ $index + 1 }}</td>
                    <td>{{ $stock->outlet?->name ?? 'N/A' }}</td>
                    <td>{{ $stock->item?->name ?? 'N/A' }}</td>
                    <td>{{ $stock->variant?->name ?? '-' }}</td>
                    <td>{{ $stock->item?->sku ?? '-' }}</td>
                    <td>{{ number_format($stock->quantity, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Halaman 1
    </div>
</body>
</html>
