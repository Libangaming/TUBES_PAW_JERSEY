@extends('layouts.admin')
@section('title', 'Master Produk')
@section('page-title', 'Master Produk Toko')
@section('content')
<div class="row g-4">
    <div class="col-md-4 bg-white border p-4 ht-card gs-admin-card">
        <h5 class="font-display mb-3">TAMBAH PRODUK BARU</h5>
        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-2"><label class="small fw-bold">SKU</label><input type="text" name="sku" class="form-control rounded-0" required></div>
            <div class="mb-2"><label class="small fw-bold">NAMA PRODUK</label><input type="text" name="name" class="form-control rounded-0" required></div>
            <div class="mb-2"><label class="small fw-bold">KATEGORI</label><select name="category" class="form-select rounded-0"><option>Jerseys</option><option>Streetwear</option><option>Accessories</option></select></div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="small fw-bold">HARGA</label><input type="number" name="price" class="form-control rounded-0" required></div>
                <div class="col-6"><label class="small fw-bold">STOK</label><input type="number" name="stock" class="form-control rounded-0" value="20" required></div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6"><label class="small fw-bold">BADGE (OPSIONAL)</label><input type="text" name="badge" class="form-control rounded-0" placeholder="NEW / HOT"></div>
                <div class="col-6"><label class="small fw-bold">WARNA CADANGAN</label><input type="color" name="color_hex" class="form-control form-control-color w-100 rounded-0" value="#800020"></div>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">FOTO PRODUK (JPG/PNG/WEBP, MAX 2MB)</label>
                <input type="file" name="image" id="productImageInput" class="form-control rounded-0" accept="image/*">
                <img id="productImagePreview" src="#" alt="Preview" class="mt-2 border d-none" style="width: 100%; max-height: 140px; object-fit: cover;">
            </div>
            <div class="mb-3"><label class="small fw-bold">DESKRIPSI</label><textarea name="description" rows="2" class="form-control rounded-0" placeholder="Deskripsi singkat produk..."></textarea></div>
            <button class="btn btn-ht-primary w-100">SIMPAN PRODUK</button>
        </form>
    </div>
    <div class="col-md-8 bg-white border table-responsive ht-card gs-admin-card ht-skeleton-wrap">
        <div class="ht-skeleton-overlay">
            <div class="ht-skeleton ht-skeleton-line"></div>
            <div class="ht-skeleton ht-skeleton-line medium"></div>
            <div class="ht-skeleton ht-skeleton-line"></div>
        </div>
        <table class="table align-middle mb-0">
            <thead class="table-light small"><tr><th>FOTO</th><th>SKU</th><th>NAMA</th><th>KATEGORI</th><th>HARGA</th><th>STOK</th><th></th></tr></thead>
            <tbody>
                @foreach($products as $p)
                <tr class="gs-admin-row">
                    <td>
                        @if($p->image_path)
                            <img src="{{ asset('storage/' . $p->image_path) }}" alt="{{ $p->name }}" class="border" style="width: 48px; height: 48px; object-fit: cover;">
                        @else
                            <div class="border d-flex align-items-center justify-content-center text-white font-display" style="width: 48px; height: 48px; background: {{ $p->color_hex }}; font-size: 0.75rem;">H&T</div>
                        @endif
                    </td>
                    <td>{{ $p->sku }}</td><td class="fw-bold">{{ $p->name }}</td><td>{{ $p->category }}</td>
                    <td>Rp {{ number_format($p->price,0,',','.') }}</td><td>{{ $p->stock }}</td>
                    <td>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-0" data-bs-toggle="modal" data-bs-target="#detailProduct{{ $p->id }}" title="Lihat Detail">
                                <i class="bi bi-eye"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-warning rounded-0" data-bs-toggle="modal" data-bs-target="#editProduct{{ $p->id }}" title="Edit Produk">
                                <i class="bi bi-pencil"></i>
                            </button>
                            <form action="{{ route('admin.products.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Hapus produk ini?');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Hapus Produk"><i class="bi bi-trash"></i></button>
                            </form>
                        </div>

                        <div class="modal fade" id="detailProduct{{ $p->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content rounded-0">
                                    <div class="modal-header">
                                        <h5 class="modal-title font-display">DETAIL PRODUK</h5>
                                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                    </div>
                                    <div class="modal-body">
                                        <div class="row g-3">
                                            <div class="col-4">
                                                @if($p->image_path)
                                                    <img src="{{ asset('storage/' . $p->image_path) }}" alt="{{ $p->name }}" class="w-100 border" style="height: 140px; object-fit: cover;">
                                                @else
                                                    <div class="d-flex align-items-center justify-content-center text-white font-display w-100" style="height: 140px; background: {{ $p->color_hex }};">H&T</div>
                                                @endif
                                            </div>
                                            <div class="col-8">
                                                <div class="small fw-bold text-danger">{{ $p->sku }}</div>
                                                <h5 class="font-display mb-1">{{ $p->name }}</h5>
                                                <div class="small text-muted mb-2">{{ $p->category }}{{ $p->badge ? ' - ' . $p->badge : '' }}</div>
                                                <div class="fw-bold mb-1">Rp {{ number_format($p->price, 0, ',', '.') }}</div>
                                                <div class="small">Stok: {{ $p->stock }}</div>
                                            </div>
                                            <div class="col-12">
                                                <div class="small fw-bold mb-1">DESKRIPSI</div>
                                                <p class="small mb-0">{{ $p->description ?: '-' }}</p>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="modal-footer">
                                        <a href="{{ route('shop.product', $p->id) }}" target="_blank" class="btn btn-ht-outline rounded-0">LIHAT DI TOKO</a>
                                        <button type="button" class="btn btn-ht-primary rounded-0" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#editProduct{{ $p->id }}">EDIT PRODUK</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="modal fade" id="editProduct{{ $p->id }}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered modal-lg">
                                <div class="modal-content rounded-0">
                                    <form action="{{ route('admin.products.update', $p->id) }}" method="POST" enctype="multipart/form-data">
                                        @csrf
                                        @method('PUT')
                                        <div class="modal-header">
                                            <h5 class="modal-title font-display">EDIT PRODUK</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-3"><label class="small fw-bold">SKU</label><input type="text" name="sku" value="{{ $p->sku }}" class="form-control rounded-0" required></div>
                                                <div class="col-md-9"><label class="small fw-bold">NAMA PRODUK</label><input type="text" name="name" value="{{ $p->name }}" class="form-control rounded-0" required></div>
                                                <div class="col-md-4">
                                                    <label class="small fw-bold">KATEGORI</label>
                                                    <select name="category" class="form-select rounded-0">
                                                        @foreach(['Jerseys', 'Streetwear', 'Accessories'] as $category)
                                                            <option value="{{ $category }}" @selected($p->category === $category)>{{ $category }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="col-md-4"><label class="small fw-bold">HARGA</label><input type="number" name="price" value="{{ (int) $p->price }}" class="form-control rounded-0" required></div>
                                                <div class="col-md-4"><label class="small fw-bold">STOK</label><input type="number" name="stock" value="{{ $p->stock }}" class="form-control rounded-0" required></div>
                                                <div class="col-md-6"><label class="small fw-bold">BADGE</label><input type="text" name="badge" value="{{ $p->badge }}" class="form-control rounded-0" placeholder="NEW / HOT"></div>
                                                <div class="col-md-6"><label class="small fw-bold">WARNA CADANGAN</label><input type="color" name="color_hex" value="{{ $p->color_hex }}" class="form-control form-control-color w-100 rounded-0"></div>
                                                <div class="col-12"><label class="small fw-bold">FOTO PRODUK (KOSONGKAN JIKA TIDAK DIGANTI)</label><input type="file" name="image" class="form-control rounded-0" accept="image/*"></div>
                                                <div class="col-12"><label class="small fw-bold">DESKRIPSI</label><textarea name="description" rows="3" class="form-control rounded-0">{{ $p->description }}</textarea></div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-ht-outline rounded-0" data-bs-dismiss="modal">BATAL</button>
                                            <button type="submit" class="btn btn-ht-primary rounded-0">SIMPAN PERUBAHAN</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
<div class="d-flex justify-content-center mt-4">
    {{ $products->links('pagination::bootstrap-5') }}
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('productImageInput')?.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        const preview = document.getElementById('productImagePreview');
        const reader = new FileReader();
        reader.onload = (e) => {
            preview.src = e.target.result;
            preview.classList.remove('d-none');
        };
        reader.readAsDataURL(file);
    });
</script>
@endpush