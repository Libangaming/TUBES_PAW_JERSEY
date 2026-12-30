@extends('layouts.app')
@section('title', 'Checkout & Shipping | Hoops & Threads')
@section('content')
@php
    $subtotal = $type === 'custom' ? $customDraft['subtotal'] : collect($cart)->sum(fn($i) => $i['price'] * $i['quantity']);
    $totalQty = $type === 'custom' ? (int) $customDraft['custom_qty'] : (int) collect($cart)->sum(fn($i) => (int) $i['quantity']);
    $defaultRegion = old('shipping_region', 'jawa_barat');
    $initialShipping = \App\Models\Order::calculateShipping($defaultRegion, (float) $subtotal, $totalQty);
    $grandTotal = $subtotal + $initialShipping['total_shipping'];
    $zones = \App\Models\Order::SHIPPING_ZONES;
@endphp
<div class="container py-5">
    <h1 class="display-6 fw-bold mb-4">CHECKOUT & SHIPPING</h1>
    <form action="{{ route('shop.checkout.process') }}" method="POST" id="checkoutForm">
        @csrf
        <input type="hidden" name="order_type" value="{{ $type }}">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="bg-white border p-4 mb-4 ht-card gs-reveal">
                    <h5 class="font-display mb-3">1. ALAMAT &amp; WILAYAH PENGIRIMAN</h5>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="small fw-bold">NAMA PENERIMA</label>
                            <input type="text" name="recipient_name" class="form-control form-control-ht" value="{{ old('recipient_name', Auth::user()->name) }}" required>
                        </div>
                        <div class="col-md-6">
                            <label class="small fw-bold">NO. WHATSAPP</label>
                            <input type="text" name="whatsapp_number" inputmode="numeric" class="form-control form-control-ht" value="{{ old('whatsapp_number', Auth::user()->whatsapp_number) }}" required>
                        </div>
                        <div class="col-12">
                            <label for="shippingRegion" class="small fw-bold">WILAYAH / PULAU PENGIRIMAN *</label>
                            <select name="shipping_region" id="shippingRegion" class="form-select form-select-ht @error('shipping_region') is-invalid @enderror" required>
                                @foreach($zones as $zoneKey => $zone)
                                    <option value="{{ $zoneKey }}" @selected($defaultRegion === $zoneKey)>
                                        {{ $zone['label'] }}
                                        @if($zone['supported'])
                                            — Estimasi {{ $zone['estimate'] }}
                                            @if($zone['outer_surcharge'] > 0)
                                                (+Rp {{ number_format($zone['outer_surcharge'], 0, ',', '.') }})
                                            @endif
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                            @error('shipping_region')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-12">
                            <div class="p-3 border small" style="background: #FFF9F2;">
                                <div class="fw-bold mb-1" style="color: var(--maroon);"><i class="bi bi-truck me-1"></i> Ketentuan &amp; Batasan Pengiriman</div>
                                <ul class="mb-0 ps-3 text-muted-ht">
                                    <li>Pengiriman berasal dari <strong>Kota Bandung (Pulau Jawa)</strong> dan hanya melayani wilayah Indonesia.</li>
                                    <li>Gratis ongkir dasar (&ge; Rp 750.000) berlaku penuh untuk <strong>Pulau Jawa</strong>.</li>
                                    <li>Pengiriman <strong>Luar Pulau</strong> dikenakan <strong>tambahan ongkir luar pulau</strong> serta biaya packing kargo tambahan untuk pesanan &gt; 15 pcs (tidak berlaku kurir instan / ambil di toko).</li>
                                    <li>Zona jauh (NTT, Maluku &amp; Papua) dibatasi maksimal <strong>50 pcs</strong> per transaksi.</li>
                                </ul>
                            </div>
                            <div id="shippingRestrictionAlert" class="alert alert-danger small mt-2 mb-0 d-none"></div>
                        </div>
                        <div class="col-12">
                            <label class="small fw-bold">ALAMAT LENGKAP</label>
                            <textarea name="shipping_address" rows="3" class="form-control form-control-ht" placeholder="Jalan, No. Rumah, Kecamatan, Kota/Kabupaten, Kode Pos" required>{{ old('shipping_address', Auth::user()->address) }}</textarea>
                        </div>
                    </div>
                </div>

                <div class="bg-white border p-4">
                    <h5 class="font-display mb-3">2. METODE PEMBAYARAN (QRIS / TRANSFER)</h5>
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label class="border p-3 d-block" style="cursor:pointer;">
                                <input type="radio" name="payment_method" value="qris" checked>
                                <strong class="ms-1"><i class="bi bi-qr-code-scan"></i> QRIS Instan</strong>
                                <div class="small text-muted-ht">Scan QR GoPay, OVO, DANA, ShopeePay, M-Banking</div>
                            </label>
                        </div>
                        <div class="col-md-6">
                            <label class="border p-3 d-block" style="cursor:pointer;">
                                <input type="radio" name="payment_method" value="transfer">
                                <strong class="ms-1"><i class="bi bi-bank"></i> Transfer Bank</strong>
                                <div class="small text-muted-ht">BCA 8820192831 a.n. Hoops & Threads</div>
                            </label>
                        </div>
                    </div>

                    @if($type === 'custom')
                        <h6 class="font-display mt-4 mb-2">SKEMA PEMBAYARAN CUSTOM JERSEY</h6>
                        <div class="form-check border p-3 mb-2">
                            <input class="form-check-input" type="radio" name="payment_scheme" value="dp_50" id="sDp" checked>
                            <label class="form-check-label" for="sDp"><strong>DP 50% di Awal</strong> (Sisa 50% wajib dilunasi sebelum masuk tahap Printing sublimasi)</label>
                        </div>
                        <div class="form-check border p-3">
                            <input class="form-check-input" type="radio" name="payment_scheme" value="full_payment" id="sFull">
                            <label class="form-check-label" for="sFull"><strong>Bayar Lunas 100%</strong></label>
                        </div>
                    @else
                        <input type="hidden" name="payment_scheme" value="full_payment">
                    @endif
                </div>
            </div>

            <div class="col-lg-5">
                <div class="p-4" style="background: var(--dark); border: 1px solid rgba(128,0,32,0.15);">
                    <h5 class="font-display mb-3">ORDER SUMMARY</h5>
                    @if($type === 'custom')
                        <div class="small mb-1"><strong>Custom Jersey:</strong> {{ strtoupper($customDraft['team_name']) }} ({{ $customDraft['custom_qty'] }} pcs)</div>
                        <div class="small text-muted-ht mb-2">{{ $customDraft['template_name'] ?? '-' }} • {{ $customDraft['sleeve_type'] ?? '' }} • {{ $customDraft['fit_type'] ?? '' }}</div>
                    @else
                        @foreach($cartItems as $c)
                            <div class="d-flex justify-content-between small mb-1"><span>{{ $c['name'] }} ({{ $c['size'] }}) x{{ $c['quantity'] }}</span><span>Rp {{ number_format($c['price']*$c['quantity'],0,',','.') }}</span></div>
                        @endforeach
                        <div class="d-flex justify-content-center mt-2">
                            {{ $cartItems->links('pagination::bootstrap-5') }}
                        </div>
                    @endif
                    <hr>
                    <div class="d-flex justify-content-between small mb-1">
                        <span>Subtotal ({{ $totalQty }} pcs)</span>
                        <span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="shippingBaseLabel">Ongkir Dasar {{ $initialShipping['free_base_shipping'] ? '(Gratis ≥ 750K)' : '' }}</span>
                        <span id="shippingBaseCost">Rp {{ number_format($initialShipping['base_cost'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-1 {{ $initialShipping['surcharge'] > 0 ? '' : 'd-none' }}" id="shippingSurchargeRow">
                        <span>Tambahan Luar Pulau &amp; Packing Kargo</span>
                        <span class="text-danger fw-semibold" id="shippingSurchargeCost">Rp {{ number_format($initialShipping['surcharge'], 0, ',', '.') }}</span>
                    </div>
                    <div class="d-flex justify-content-between small mb-2">
                        <span>Estimasi Waktu</span>
                        <span class="text-end" id="shippingEstimateText">
                            {{ $type === 'custom' ? 'Produksi 10-14 Hr + ' : 'Packing 1 Hr + ' }}Kirim {{ $initialShipping['estimate'] }}
                        </span>
                    </div>
                    <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mb-4">
                        <span>TOTAL</span>
                        <span id="grandTotalText">Rp {{ number_format($grandTotal, 0, ',', '.') }}</span>
                    </div>
                    <button type="submit" id="checkoutSubmitBtn" class="btn btn-ht-primary w-100 py-3">BUAT PESANAN &amp; INVOICE</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const zones = @json($zones);
        const subtotal = {{ (float) $subtotal }};
        const totalQty = {{ (int) $totalQty }};
        const orderType = @json($type);

        const regionSelect = document.getElementById('shippingRegion');
        const baseLabel = document.getElementById('shippingBaseLabel');
        const baseCostEl = document.getElementById('shippingBaseCost');
        const surchargeRow = document.getElementById('shippingSurchargeRow');
        const surchargeCostEl = document.getElementById('shippingSurchargeCost');
        const estimateText = document.getElementById('shippingEstimateText');
        const grandTotalText = document.getElementById('grandTotalText');
        const restrictionAlert = document.getElementById('shippingRestrictionAlert');
        const submitBtn = document.getElementById('checkoutSubmitBtn');

        const formatRp = (num) => 'Rp ' + Math.round(num).toLocaleString('id-ID');

        const recalc = () => {
            const key = regionSelect.value;
            const zone = zones[key] || zones['jawa_lainnya'];

            if (!zone.supported) {
                restrictionAlert.textContent = 'Maaf, pengiriman saat ini dibatasi hanya untuk wilayah Indonesia (tidak melayani luar negeri).';
                restrictionAlert.classList.remove('d-none');
                submitBtn.disabled = true;
                estimateText.textContent = 'Tidak Tersedia';
                baseCostEl.textContent = '-';
                surchargeRow.classList.add('d-none');
                grandTotalText.textContent = '-';
                return;
            }

            if (totalQty > zone.max_qty) {
                restrictionAlert.textContent = `Maksimal ${zone.max_qty} pcs per transaksi untuk wilayah ${zone.label}. Silakan kurangi jumlah atau hubungi admin untuk kargo khusus.`;
                restrictionAlert.classList.remove('d-none');
                submitBtn.disabled = true;
            } else {
                restrictionAlert.classList.add('d-none');
                submitBtn.disabled = false;
            }

            const freeBase = subtotal >= 750000;
            const baseCost = freeBase ? 0 : zone.base_cost;
            const cargoSurcharge = (zone.is_outer_island && totalQty > 15)
                ? Math.floor((totalQty - 1) / 15) * zone.cargo_per_block
                : 0;
            const surcharge = zone.outer_surcharge + cargoSurcharge;
            const grandTotal = subtotal + baseCost + surcharge;

            baseLabel.textContent = freeBase ? 'Ongkir Dasar (Gratis ≥ 750K)' : 'Ongkir Dasar';
            baseCostEl.textContent = formatRp(baseCost);

            if (surcharge > 0) {
                surchargeRow.classList.remove('d-none');
                surchargeCostEl.textContent = formatRp(surcharge);
            } else {
                surchargeRow.classList.add('d-none');
            }

            const prepLabel = orderType === 'custom'
                ? (totalQty > 100 ? 'Produksi 15-21 Hr + ' : (totalQty > 30 ? 'Produksi 12-17 Hr + ' : 'Produksi 10-14 Hr + '))
                : 'Packing 1 Hr + ';
            estimateText.textContent = prepLabel + 'Kirim ' + zone.estimate;
            grandTotalText.textContent = formatRp(grandTotal);
        };

        regionSelect?.addEventListener('change', recalc);
        recalc();
    })();
</script>
@endpush
