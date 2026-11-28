@extends('layouts.app')
@section('title', 'Shopping Cart | Hoops & Threads')
@section('content')
<div class="container py-5">
    <h1 class="display-6 fw-bold mb-4">SHOPPING CART</h1>
    @if($cartItems->isEmpty())
        <div class="bg-white border p-5 text-center">
            <p class="text-muted-ht">Keranjang belanjamu masih kosong.</p>
            <a href="{{ route('shop.catalog') }}" class="btn btn-ht-primary">MULAI BELANJA</a>
        </div>
    @else
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="bg-white border table-responsive ht-card gs-reveal">
                    <table class="table align-middle mb-0">
                        <thead style="background: var(--dark);"><tr class="small"><th>PRODUK</th><th>SIZE</th><th>QTY</th><th>SUBTOTAL</th><th></th></tr></thead>
                        <tbody>
                            @foreach($cartItems as $key => $item)
                            @php $sub = $item['price'] * $item['quantity']; @endphp
                            <tr>
                                <td class="fw-bold">{{ $item['name'] }}</td>
                                <td>{{ $item['size'] }}</td>
                                <td>{{ $item['quantity'] }}</td>
                                <td>Rp {{ number_format($sub, 0, ',', '.') }}</td>
                                <td>
                                    <form action="{{ route('shop.cart.remove', $key) }}" method="POST">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger rounded-0"><i class="bi bi-trash"></i></button></form>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="d-flex justify-content-center mt-4">
                    {{ $cartItems->links('pagination::bootstrap-5') }}
                </div>
            </div>
            <div class="col-lg-4">
                <div class="bg-white border p-4">
                    <h5 class="font-display mb-3">RINGKASAN KERANJANG</h5>
                    <div class="d-flex justify-content-between mb-3"><span>Subtotal</span><strong>Rp {{ number_format($total, 0, ',', '.') }}</strong></div>
                    <a href="{{ route('shop.checkout', ['type' => 'regular']) }}" class="btn btn-ht-primary w-100 py-3">LANJUT KE CHECKOUT</a>
                </div>
            </div>
        </div>
    @endif
</div>
@endsection