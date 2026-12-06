<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Keuangan & Penjualan - PT Hoops & Threads Indonesia</title>
    <style>
        @page { size: A4 landscape; margin: 14mm; }
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
            margin: 0;
            padding: 24px 32px;
            color: #1F2937;
            background: #F4F1EC;
            font-size: 12px;
            line-height: 1.45;
        }
        .sheet {
            max-width: 1060px;
            margin: 0 auto;
            background: #FFFFFF;
            padding: 28px 34px;
            border: 1px solid #E5DED5;
        }
        .print-toolbar {
            max-width: 1060px;
            margin: 0 auto 14px;
            display: flex;
            justify-content: flex-end;
            gap: 8px;
        }
        .btn-print {
            background: #800020;
            color: #FFFFFF;
            border: none;
            padding: 8px 16px;
            font-weight: 700;
            font-size: 12px;
            cursor: pointer;
        }
        .btn-back {
            background: #FFFFFF;
            color: #800020;
            border: 1px solid #800020;
            padding: 8px 14px;
            font-weight: 600;
            font-size: 12px;
            text-decoration: none;
        }
        .letterhead {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            border-bottom: 3px solid #800020;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand-wrap { display: flex; align-items: center; gap: 14px; }
        .brand-logo {
            width: 54px;
            height: 54px;
            background: #800020;
            color: #FFF9F2;
            font-weight: 800;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            letter-spacing: 1px;
        }
        .company-name { font-size: 18px; font-weight: 800; color: #800020; margin: 0 0 2px; letter-spacing: 0.4px; }
        .company-sub { font-size: 11px; color: #4B5563; margin: 0; }
        .doc-meta { text-align: right; font-size: 11px; color: #374151; }
        .doc-title { font-size: 14px; font-weight: 800; color: #111827; text-transform: uppercase; letter-spacing: 0.8px; margin-bottom: 4px; }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 12px;
            margin-bottom: 20px;
        }
        .kpi-box {
            border: 1px solid #E5DED5;
            background: #FFFDF9;
            padding: 10px 14px;
            border-top: 3px solid #800020;
        }
        .kpi-label { font-size: 10px; font-weight: 700; color: #6B7280; text-transform: uppercase; letter-spacing: 0.5px; }
        .kpi-value { font-size: 16px; font-weight: 800; color: #111827; margin-top: 4px; }
        .kpi-value.green { color: #15803D; }
        .kpi-value.red { color: #B91C1C; }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 6px;
            font-size: 11.5px;
        }
        thead th {
            background: #800020;
            color: #FFF9F2;
            padding: 9px 10px;
            text-align: left;
            font-weight: 700;
            font-size: 10.5px;
            letter-spacing: 0.4px;
            border: 1px solid #800020;
        }
        tbody td {
            padding: 8px 10px;
            border: 1px solid #E5E7EB;
            vertical-align: middle;
        }
        tbody tr:nth-child(even) { background: #FAF7F4; }
        tfoot td {
            background: #F3E6D5;
            font-weight: 800;
            padding: 10px;
            border: 1px solid #D6C3AC;
            color: #111827;
        }
        .text-right { text-align: right !important; }
        .text-center { text-align: center !important; }
        .badge {
            display: inline-block;
            padding: 2px 7px;
            font-size: 10px;
            font-weight: 700;
            border-radius: 2px;
        }
        .badge-paid { background: #DCFCE7; color: #166534; }
        .badge-dp { background: #FEF3C7; color: #92400E; }
        .footer-sign {
            margin-top: 28px;
            display: flex;
            justify-content: space-between;
            align-items: flex-end;
            font-size: 11px;
        }
        .sign-box {
            text-align: center;
            width: 220px;
        }
        .sign-space {
            height: 60px;
            border-bottom: 1px solid #374151;
            margin-bottom: 6px;
        }
        @media print {
            body { background: #FFFFFF; padding: 0; }
            .sheet { border: none; padding: 0; max-width: 100%; }
            .print-toolbar { display: none; }
        }
    </style>
</head>
<body onload="window.print()">
    @php
        $totalGrand = $orders->sum('grand_total');
        $periodeLabel = ($startDate || $endDate)
            ? (($startDate ? \Carbon\Carbon::parse($startDate)->format('d M Y') : 'Awal') . ' s/d ' . ($endDate ? \Carbon\Carbon::parse($endDate)->format('d M Y') : 'Sekarang'))
            : 'Semua Periode';
    @endphp

    <div class="print-toolbar">
        <a href="{{ route('admin.reports') }}" class="btn-back">← Kembali</a>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    <div class="sheet">
        <div class="letterhead">
            <div class="brand-wrap">
                <div class="brand-logo">H&amp;T</div>
                <div>
                    <div class="company-name">PT HOOPS &amp; THREADS INDONESIA</div>
                    <p class="company-sub">Courtside Sportswear &amp; Custom Jersey Atelier</p>
                    <p class="company-sub">Jl. Telekomunikasi No. 1, Kab. Bandung • Telp: (022) 8820-1928 • finance@hoopsthreads.co.id</p>
                </div>
            </div>
            <div class="doc-meta">
                <div class="doc-title">Laporan Penjualan &amp; Keuangan</div>
                <div><strong>No. Dokumen:</strong> RPT-HT-{{ date('Ymd-His') }}</div>
                <div><strong>Periode:</strong> {{ $periodeLabel }}</div>
                <div><strong>Tanggal Cetak:</strong> {{ now()->format('d M Y, H:i') }} WIB</div>
                <div><strong>Dicetak Oleh:</strong> {{ $printedBy ?? 'Administrator' }}</div>
            </div>
        </div>

        <div class="summary-grid">
            <div class="kpi-box">
                <div class="kpi-label">Total Transaksi Masuk</div>
                <div class="kpi-value">{{ $orders->count() }} Order</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Nilai Bruto Keseluruhan</div>
                <div class="kpi-value">Rp {{ number_format($totalGrand, 0, ',', '.') }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Total Omzet Diterima</div>
                <div class="kpi-value green">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</div>
            </div>
            <div class="kpi-box">
                <div class="kpi-label">Sisa Piutang DP</div>
                <div class="kpi-value red">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</div>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th class="text-center" style="width: 38px;">NO</th>
                    <th style="width: 86px;">TANGGAL</th>
                    <th style="width: 112px;">KODE ORDER</th>
                    <th>CUSTOMER</th>
                    <th class="text-center" style="width: 75px;">TIPE</th>
                    <th class="text-center" style="width: 78px;">METODE</th>
                    <th class="text-center" style="width: 100px;">STATUS BAYAR</th>
                    <th class="text-right" style="width: 120px;">TOTAL TAGIHAN</th>
                    <th class="text-right" style="width: 120px;">DIBAYAR</th>
                    <th class="text-right" style="width: 110px;">SISA DP</th>
                </tr>
            </thead>
            <tbody>
                @forelse($orders as $index => $o)
                @php
                    $payment = $o->payment;
                    $isPaid = $payment?->payment_status === 'paid_in_full';
                @endphp
                <tr>
                    <td class="text-center">{{ $index + 1 }}</td>
                    <td>{{ $o->created_at->format('d/m/Y') }}</td>
                    <td><strong>{{ $o->order_code }}</strong></td>
                    <td>{{ $o->checkout?->recipient_name ?? '-' }}</td>
                    <td class="text-center">{{ strtoupper($o->order_type) }}</td>
                    <td class="text-center">{{ strtoupper($payment?->payment_method ?? '-') }}</td>
                    <td class="text-center">
                        <span class="badge {{ $isPaid ? 'badge-paid' : 'badge-dp' }}">
                            {{ $isPaid ? 'LUNAS' : 'DP 50%' }}
                        </span>
                    </td>
                    <td class="text-right">Rp {{ number_format($o->grand_total, 0, ',', '.') }}</td>
                    <td class="text-right"><strong>Rp {{ number_format($payment?->paid_amount ?? 0, 0, ',', '.') }}</strong></td>
                    <td class="text-right">Rp {{ number_format($payment?->remaining_amount ?? 0, 0, ',', '.') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="10" class="text-center" style="padding: 20px;">Tidak ada transaksi pada periode yang dipilih.</td>
                </tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="7" class="text-right">GRAND TOTAL KESELURUHAN</td>
                    <td class="text-right">Rp {{ number_format($totalGrand, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($totalOmzet, 0, ',', '.') }}</td>
                    <td class="text-right">Rp {{ number_format($totalPiutang, 0, ',', '.') }}</td>
                </tr>
            </tfoot>
        </table>

        <div class="footer-sign">
            <div style="color: #6B7280; max-width: 520px;">
                <strong>Catatan Keuangan:</strong><br>
                Dokumen ini dihasilkan secara resmi oleh sistem Hoops &amp; Threads ERP. Seluruh nominal pembayaran tercatat dalam mata uang Rupiah (IDR).
            </div>
            <div class="sign-box">
                <div>Bandung, {{ now()->format('d M Y') }}</div>
                <div>Mengetahui &amp; Menyetujui,</div>
                <div class="sign-space"></div>
                <div><strong>{{ $printedBy ?? 'Finance & Admin' }}</strong></div>
                <div style="color: #6B7280;">Finance / Admin Hoops &amp; Threads</div>
            </div>
        </div>
    </div>
</body>
</html>
