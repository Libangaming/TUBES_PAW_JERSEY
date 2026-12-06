@extends('layouts.app')
@section('title', 'Checkout & Shipping | Hoops & Threads')
@section('content')
<div class="container py-5">
    <h1 class="display-6 fw-bold mb-4">CHECKOUT & SHIPPING</h1>
    <form action="{{ route('shop.checkout.process') }}" method="POST">
        @csrf
        <input type="hidden" name="order_type" value="{{ $type }}">
        <div class="row g-5">
            <div class="col-lg-7">
                <div class="bg-white border p-4 mb-4 ht-card gs-reveal">
                    <h5 class="font-display mb-3">1. ALAMAT PENGIRIMAN</h5>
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
                @php
                    $subtotal = $type === 'custom' ? $customDraft['subtotal'] : collect($cart)->sum(fn($i) => $i['price'] * $i['quantity']);
                    $shipping = $subtotal >= 750000 ? 0 : 25000;
                    $grandTotal = $subtotal + $shipping;
                @endphp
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
                    <div class="d-flex justify-content-between small mb-1"><span>Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between small mb-2"><span>Ongkir {{ $shipping == 0 ? '(Gratis > 750K)' : '' }}</span><span>Rp {{ number_format($shipping, 0, ',', '.') }}</span></div>
                    <div class="d-flex justify-content-between fw-bold fs-5 border-top pt-2 mb-4"><span>TOTAL</span><span>Rp {{ number_format($grandTotal, 0, ',', '.') }}</span></div>
                    <button type="submit" class="btn btn-ht-primary w-100 py-3">BUAT PESANAN & INVOICE</button>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection
