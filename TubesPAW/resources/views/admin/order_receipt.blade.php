<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Kwitansi Pembelian - {{ $order->order_code }}</title>
    <style>
        @page { size: A4 portrait; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 24px;
            background: #F4F1EC;
            color: #1F2937;
            font-size: 12.5px;
        }
        .toolbar {
            max-width: 780px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-primary {
            background: #800020;
            color: #FFF;
            border: none;
            padding: 9px 18px;
            font-weight: 700;
            cursor: pointer;
            font-size: 12px;
        }
        .btn-outline {
            background: #FFF;
            color: #800020;
            border: 1px solid #800020;
            padding: 8px 14px;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
        }
        .receipt-card {
            max-width: 780px;
            margin: 0 auto;
            background: #FFFFFF;
            border: 2px solid #800020;
            padding: 28px 32px;
        }
        .header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 2px solid #800020;
            padding-bottom: 14px;
            margin-bottom: 20px;
        }
        .brand { display: flex; gap: 12px; align-items: center; }
        .logo-box {
            width: 50px;
            height: 50px;
            background: #800020;
            color: #FFF9F2;
            font-weight: 800;
            font-size: 17px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .company-title { font-size: 17px; font-weight: 800; color: #800020; }
        .receipt-badge {
            text-align: right;
        }
        .receipt-title {
            font-size: 18px;
            font-weight: 800;
            letter-spacing: 1px;
            color: #800020;
        }
        .meta-row {
            display: grid;
            grid-template-columns: 180px 1fr;
            gap: 8px;
            padding: 7px 0;
            border-bottom: 1px dashed #E5DED5;
        }
        .meta-label { font-weight: 700; color: #4B5563; }
        .terbilang-box {
            margin: 16px 0;
            padding: 12px 16px;
            background: #FFF5EE;
            border-left: 4px solid #800020;
            font-style: italic;
            font-weight: 700;
            color: #800020;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 14px;
            font-size: 12px;
        }
        th {
            background: #800020;
            color: #FFF9F2;
            text-align: left;
            padding: 8px 10px;
        }
        td {
            border: 1px solid #E5E7EB;
            padding: 8px 10px;
        }
        .text-right { text-align: right !important; }
        .summary-table {
            width: 320px;
            margin-left: auto;
            margin-top: 14px;
        }
        .summary-table td { border: none; border-bottom: 1px solid #E5E7EB; padding: 6px 8px; }
        .summary-table tr.total td { font-weight: 800; font-size: 14px; color: #800020; border-top: 2px solid #800020; }
        .footer {
            margin-top: 28px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
        }
        .status-stamp {
            border: 3px solid #15803D;
            color: #15803D;
            padding: 6px 18px;
            font-weight: 800;
            font-size: 15px;
            letter-spacing: 2px;
            transform: rotate(-4deg);
            display: inline-block;
        }
        .status-stamp.pending { border-color: #B45309; color: #B45309; }
        .sign-area { width: 210px; text-align: center; font-size: 12px; }
        .sign-line { height: 55px; border-bottom: 1px solid #374151; margin-bottom: 6px; }
        @media print {
            body { background: #FFF; padding: 0; }
            .toolbar { display: none; }
            .receipt-card { border-width: 1.5px; }
        }
    </style>
</head>
<body>
    @php
        $payment = $order->payment;
        $checkout = $order->checkout;
        $custom = $order->customDesign;
        $paidAmount = (float) ($payment?->paid_amount ?? 0);
        $isPaidInFull = $order->isPaidInFull();
        $receiptNumber = 'KWT-' . $order->order_code;
    @endphp

    <div class="toolbar">
        <a href="{{ route('shop.invoice', $order->order_code) }}" class="btn-outline">← Kembali ke Invoice</a>
        <button type="button" class="btn-primary" onclick="window.print()">Cetak / Download Kwitansi PDF</button>
    </div>

    <div class="receipt-card">
        <div class="header">
            <div class="brand">
                <div class="logo-box">H&amp;T</div>
                <div>
                    <div class="company-title">PT HOOPS &amp; THREADS INDONESIA</div>
                    <div style="font-size: 11px; color: #6B7280;">Courtside Sportswear &amp; Custom Jersey Atelier</div>
                    <div style="font-size: 11px; color: #6B7280;">Jl. Telekomunikasi No. 1, Kab. Bandung</div>
                </div>
            </div>
            <div class="receipt-badge">
                <div class="receipt-title">KWITANSI PEMBELIAN</div>
                <div style="font-size: 11px;"><strong>No. Kwitansi:</strong> {{ $receiptNumber }}</div>
                <div style="font-size: 11px;"><strong>Kode Order:</strong> {{ $order->order_code }}</div>
                <div style="font-size: 11px;"><strong>Tanggal:</strong> {{ now()->format('d M Y') }}</div>
            </div>
        </div>

        <div class="meta-row">
            <div class="meta-label">Sudah Terima Dari</div>
            <div><strong>{{ $checkout?->recipient_name ?? $order->user?->name ?? '-' }}</strong> ({{ $checkout?->whatsapp_number ?? '-' }})</div>
        </div>
        <div class="meta-row">
            <div class="meta-label">Alamat Pengiriman</div>
            <div>
                {{ $checkout?->shipping_address ?? '-' }}
                <div style="font-size: 11px; color: #6B7280; margin-top: 2px;">
                    Wilayah: <strong>{{ \App\Models\Order::SHIPPING_ZONES[$checkout?->shipping_region ?? 'jawa_lainnya']['label'] ?? 'Pulau Jawa' }}</strong>
                    @if($checkout?->shipping_is_outer_island)
                        • <strong style="color: #B45309;">LUAR PULAU</strong>
                    @endif
                    @if($checkout?->shipping_estimate)
                        • Estimasi Kirim: {{ $checkout->shipping_estimate }}
                    @endif
                </div>
            </div>
        </div>
        <div class="meta-row">
            <div class="meta-label">Metode Pembayaran</div>
            <div>{{ strtoupper($payment?->payment_method ?? '-') }} ({{ $payment?->payment_scheme === 'dp_50' ? 'Skema DP 50%' : 'Pembayaran Lunas 100%' }})</div>
        </div>
        <div class="meta-row">
            <div class="meta-label">Untuk Pembayaran</div>
            <div>
                @if($order->order_type === 'custom' && $custom)
                    Pemesanan Custom Jersey Tim <strong>{{ $custom->team_name }}</strong> ({{ $custom->custom_qty }} pcs • {{ $custom->template?->name ?? $custom->jersey_type }})
                @else
                    Pemesanan Produk Reguler Hoops &amp; Threads ({{ $order->items->sum('quantity') }} item)
                @endif
            </div>
        </div>

        <div class="terbilang-box">
            Uang Sejumlah : # {{ \App\Models\Order::formatTerbilang($paidAmount) }} #
        </div>

        <table>
            <thead>
                <tr>
                    <th>DESKRIPSI ITEM</th>
                    <th style="width: 110px;">SPESIFIKASI</th>
                    <th class="text-right" style="width: 70px;">QTY</th>
                    <th class="text-right" style="width: 130px;">HARGA</th>
                    <th class="text-right" style="width: 140px;">SUBTOTAL</th>
                </tr>
            </thead>
            <tbody>
                @if($order->order_type === 'custom' && $custom)
                    @php
                        $unit = $custom->custom_qty > 0 ? ($order->subtotal / $custom->custom_qty) : $order->subtotal;
                    @endphp
                    <tr>
                        <td>Custom Jersey — {{ $custom->team_name }} ({{ $custom->template?->name ?? $custom->jersey_type }})</td>
                        <td>{{ $custom->sleeve_type ?? '-' }} / {{ $custom->fit_type ?? '-' }}</td>
                        <td class="text-right">{{ $custom->custom_qty }}</td>
                        <td class="text-right">Rp {{ number_format($unit, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
                    </tr>
                @else
                    @foreach($order->items as $item)
                    <tr>
                        <td>{{ $item->product->name ?? 'Produk' }}</td>
                        <td>Size {{ $item->size }}</td>
                        <td class="text-right">{{ $item->quantity }}</td>
                        <td class="text-right">Rp {{ number_format($item->price, 0, ',', '.') }}</td>
                        <td class="text-right">Rp {{ number_format($item->price * $item->quantity, 0, ',', '.') }}</td>
                    </tr>
                    @endforeach
                @endif
            </tbody>
        </table>

        <table class="summary-table">
            <tr>
                <td>Subtotal Produk</td>
                <td class="text-right">Rp {{ number_format($order->subtotal, 0, ',', '.') }}</td>
            </tr>
            <tr>
                <td>Ongkos Kirim</td>
                <td class="text-right">Rp {{ number_format($order->shipping_cost, 0, ',', '.') }}</td>
            </tr>
            @if((float) ($checkout?->shipping_surcharge ?? 0) > 0)
            <tr>
                <td style="font-size: 11px; color: #6B7280;">&nbsp;&nbsp;(Termasuk Tambahan Luar Pulau/Kargo)</td>
                <td class="text-right" style="font-size: 11px; color: #6B7280;">Rp {{ number_format((float) $checkout->shipping_surcharge, 0, ',', '.') }}</td>
            </tr>
            @endif
            <tr>
                <td>Total Tagihan</td>
                <td class="text-right"><strong>Rp {{ number_format($order->grand_total, 0, ',', '.') }}</strong></td>
            </tr>
            <tr>
                <td>Total Dibayar</td>
                <td class="text-right" style="color: #15803D; font-weight: 700;">Rp {{ number_format($paidAmount, 0, ',', '.') }}</td>
            </tr>
            <tr class="total">
                <td>Sisa Tagihan</td>
                <td class="text-right">Rp {{ number_format($payment?->remaining_amount ?? 0, 0, ',', '.') }}</td>
            </tr>
        </table>

        <div class="footer">
            <div>
                <div class="status-stamp {{ $isPaidInFull ? '' : 'pending' }}">
                    {{ $isPaidInFull ? 'LUNAS' : strtoupper(str_replace('_', ' ', $payment?->payment_status ?? 'BELUM LUNAS')) }}
                </div>
            </div>
            <div class="sign-area">
                <div>Bandung, {{ now()->format('d M Y') }}</div>
                <div>Admin Penerima,</div>
                <div class="sign-line"></div>
                <div><strong>{{ Auth::user()->name }}</strong></div>
                <div style="color: #6B7280;">PT Hoops &amp; Threads Indonesia</div>
            </div>
        </div>
    </div>
</body>
</html>
