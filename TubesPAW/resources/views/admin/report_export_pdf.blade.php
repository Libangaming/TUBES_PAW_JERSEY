<!DOCTYPE html>
<html>
<head>
    <title>Laporan Penjualan PDF - Hoops & Threads</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 30px; color: #222; }
        h2 { color: #800020; margin-bottom: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; font-size: 12px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
        th { background-color: #800020; color: #fff; }
    </style>
</head>
<body onload="window.print()">
    <h2>LAPORAN PENJUALAN HOOPS & THREADS</h2>
    <small>Dicetak pada: {{ now()->format('d M Y, H:i') }}</small>
    <table>
        <thead>
            <tr><th>Tanggal</th><th>Kode Order</th><th>Customer</th><th>Tipe</th><th>Metode</th><th>Dibayar</th><th>Sisa</th></tr>
        </thead>
        <tbody>
            @foreach($orders as $o)
            <tr>
                <td>{{ $o->created_at->format('d/m/Y') }}</td><td>{{ $o->order_code }}</td><td>{{ $o->recipient_name }}</td>
                <td>{{ strtoupper($o->order_type) }}</td><td>{{ strtoupper($o->payment_method) }}</td>
                <td>Rp {{ number_format($o->paid_amount,0,',','.') }}</td><td>Rp {{ number_format($o->remaining_amount,0,',','.') }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    <p><strong>Total Omzet Masuk:</strong> Rp {{ number_format($totalOmzet, 0, ',', '.') }} | <strong>Total Sisa DP:</strong> Rp {{ number_format($totalPiutang, 0, ',', '.') }}</p>
</body>
</html>