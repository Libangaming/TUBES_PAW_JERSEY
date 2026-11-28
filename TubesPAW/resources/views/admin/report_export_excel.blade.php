<table border="1">
    <thead>
        <tr><th colspan="7" style="font-size:16px; font-weight:bold;">LAPORAN PENJUALAN HOOPS & THREADS</th></tr>
        <tr style="background-color:#800020; color:#ffffff;">
            <th>Tanggal</th><th>Kode Order</th><th>Customer</th><th>Tipe Order</th><th>Metode Bayar</th><th>Nominal Masuk</th><th>Sisa Tagihan</th>
        </tr>
    </thead>
    <tbody>
        @foreach($orders as $o)
        <tr>
            <td>{{ $o->created_at->format('d-m-Y') }}</td><td>{{ $o->order_code }}</td><td>{{ $o->recipient_name }}</td>
            <td>{{ strtoupper($o->order_type) }}</td><td>{{ strtoupper($o->payment_method) }}</td>
            <td>{{ $o->paid_amount }}</td><td>{{ $o->remaining_amount }}</td>
        </tr>
        @endforeach
        <tr><td colspan="5"><strong>TOTAL</strong></td><td><strong>{{ $totalOmzet }}</strong></td><td><strong>{{ $totalPiutang }}</strong></td></tr>
    </tbody>
</table>