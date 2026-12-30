@extends('layouts.admin')
@section('title', 'Master Produk')
@section('page-title', 'Master Produk Toko')
@section('content')
<div class="row g-4">
    @if(auth()->user()->isOwner())
    <div class="col-md-4 bg-white border p-4 ht-card gs-admin-card">
        <h5 class="font-display mb-3">TAMBAH PRODUK BARU</h5>
        <form action="{{ route('admin.products.store') }}" method="POST" enctype="multipart/form-data">
            @csrf
            <div class="mb-2">
                <label class="small fw-bold">SKU</label>
                <input type="text" name="sku" value="{{ old('sku') }}" class="form-control rounded-0 @error('sku') is-invalid @enderror" required>
                @error('sku')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-2">
                <label class="small fw-bold">NAMA PRODUK</label>
                <input type="text" name="name" value="{{ old('name') }}" class="form-control rounded-0 @error('name') is-invalid @enderror" required>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="mb-2">
                <label class="small fw-bold">KATEGORI</label>
                <select name="category" class="form-select rounded-0 @error('category') is-invalid @enderror">
                    @foreach(['Jerseys', 'Streetwear', 'Accessories'] as $category)
                        <option value="{{ $category }}" @selected(old('category', 'Jerseys') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                @error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="small fw-bold">HARGA</label>
                    <input type="number" name="price" value="{{ old('price') }}" class="form-control rounded-0 @error('price') is-invalid @enderror" min="10000" required>
                    @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6">
                    <label class="small fw-bold">STOK</label>
                    <input type="number" name="stock" value="{{ old('stock', 20) }}" class="form-control rounded-0 @error('stock') is-invalid @enderror" min="0" required>
                    @error('stock')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="row g-2 mb-2">
                <div class="col-6">
                    <label class="small fw-bold">BADGE (OPSIONAL)</label>
                    <input type="text" name="badge" value="{{ old('badge') }}" class="form-control rounded-0 @error('badge') is-invalid @enderror" placeholder="NEW / HOT">
                    @error('badge')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="col-6">
                    <label class="small fw-bold">WARNA CADANGAN</label>
                    <input type="color" name="color_hex" value="{{ old('color_hex', '#800020') }}" class="form-control form-control-color w-100 rounded-0 @error('color_hex') is-invalid @enderror">
                    @error('color_hex')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
            </div>
            <div class="mb-2">
                <label class="small fw-bold">FOTO PRODUK (JPG/PNG/WEBP, MAX 2MB)</label>
                <input type="file" name="image" id="productImageInput" class="form-control rounded-0 @error('image') is-invalid @enderror" accept="image/*">
                @error('image')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <img id="productImagePreview" src="#" alt="Preview" class="mt-2 border d-none" style="width: 100%; max-height: 140px; object-fit: cover;">
            </div>
            <div class="mb-3">
                <label class="small fw-bold">DESKRIPSI</label>
                <textarea name="description" rows="2" class="form-control rounded-0 @error('description') is-invalid @enderror" placeholder="Deskripsi singkat produk...">{{ old('description') }}</textarea>
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <button class="btn btn-ht-primary w-100">SIMPAN PRODUK</button>
        </form>
    </div>
    @endif

    <div class="{{ auth()->user()->isOwner() ? 'col-md-8' : 'col-12' }} bg-white border p-3 ht-card gs-admin-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <h5 class="font-display mb-0">DAFTAR PRODUK TOKO</h5>
            <form method="GET" action="{{ route('admin.products') }}" class="d-flex flex-wrap gap-1">
                <input type="text" name="search" value="{{ request('search') }}" class="form-control form-control-sm rounded-0" style="min-width: 190px;" placeholder="Cari SKU, nama, kategori...">
                <select name="category" class="form-select form-select-sm rounded-0" aria-label="Filter kategori produk" style="width: auto;">
                    <option value="">Semua Kategori</option>
                    @foreach(['Jerseys', 'Streetwear', 'Accessories'] as $category)
                        <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                    @endforeach
                </select>
                <select name="status" class="form-select form-select-sm rounded-0" aria-label="Filter status produk" style="width: auto;">
                    <option value="">Semua Status</option>
                    <option value="active" @selected(request('status') === 'active')>Aktif</option>
                    <option value="disabled" @selected(request('status') === 'disabled')>Nonaktif</option>
                </select>
                <select name="sort" class="form-select form-select-sm rounded-0" aria-label="Urutkan produk" style="width: auto;">
                    <option value="newest" @selected($sort === 'newest')>Terbaru</option>
                    <option value="name_asc" @selected($sort === 'name_asc')>Nama A-Z</option>
                    <option value="name_desc" @selected($sort === 'name_desc')>Nama Z-A</option>
                    <option value="price_asc" @selected($sort === 'price_asc')>Harga terendah</option>
                    <option value="price_desc" @selected($sort === 'price_desc')>Harga tertinggi</option>
                    <option value="stock_asc" @selected($sort === 'stock_asc')>Stok terendah</option>
                    <option value="stock_desc" @selected($sort === 'stock_desc')>Stok tertinggi</option>
                </select>
                <button type="submit" class="btn btn-sm btn-dark rounded-0"><i class="bi bi-search"></i></button>
                @if(request('search') || request('category') || request('status'))
                    <a href="{{ route('admin.products') }}" class="btn btn-sm btn-outline-secondary rounded-0" title="Reset Pencarian & Filter"><i class="bi bi-x-lg"></i></a>
                @endif
            </form>
        </div>

        <div class="table-responsive ht-skeleton-wrap">
            <div class="ht-skeleton-overlay">
                <div class="ht-skeleton ht-skeleton-line"></div>
                <div class="ht-skeleton ht-skeleton-line medium"></div>
                <div class="ht-skeleton ht-skeleton-line"></div>
            </div>
            <table class="table align-middle mb-0">
                <thead class="table-light small"><tr><th>FOTO</th><th>SKU</th><th>NAMA</th><th>KATEGORI</th><th>HARGA</th><th>STOK</th><th>STATUS</th><th>AKSI</th></tr></thead>
                <tbody>
                    @forelse($products as $p)
                    <tr class="gs-admin-row {{ !$p->is_active ? 'table-secondary opacity-75' : '' }}">
                        <td>
                            @if($p->image_path)
                                <img src="{{ asset('storage/' . $p->image_path) }}" alt="{{ $p->name }}" class="border" style="width: 44px; height: 44px; object-fit: cover;">
                            @else
                                <div class="border d-flex align-items-center justify-content-center text-white font-display" style="width: 44px; height: 44px; background: {{ $p->color_hex }}; font-size: 0.7rem;">H&T</div>
                            @endif
                        </td>
                        <td>{{ $p->sku }}</td>
                        <td class="fw-bold">
                            {{ $p->name }}
                            @if(($p->order_items_count ?? 0) > 0)
                                <div class="small fw-normal text-muted">{{ $p->order_items_count }} riwayat item order</div>
                            @endif
                        </td>
                        <td>{{ $p->category }}</td>
                        <td>Rp {{ number_format($p->price,0,',','.') }}</td>
                        <td>{{ $p->stock }}</td>
                        <td>
                            @if($p->is_active)
                                <span class="badge bg-success">AKTIF</span>
                            @else
                                <span class="badge bg-secondary">NONAKTIF</span>
                            @endif
                        </td>
                        <td>
                            <div class="d-flex gap-1">
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-0" data-bs-toggle="modal" data-bs-target="#detailProduct{{ $p->id }}" title="Lihat Detail">
                                    <i class="bi bi-eye"></i>
                                </button>
                                @if(auth()->user()->isOwner())
                                    <button type="button" class="btn btn-sm btn-outline-warning rounded-0" data-bs-toggle="modal" data-bs-target="#editProduct{{ $p->id }}" title="Edit Produk">
                                        <i class="bi bi-pencil"></i>
                                    </button>
                                    @if(($p->order_items_count ?? 0) > 0)
                                        <form action="{{ route('admin.products.toggle-status', $p->id) }}" method="POST" onsubmit="return confirm('{{ $p->is_active ? 'Nonaktifkan produk ini? Produk tidak akan tampil di toko namun riwayat pesanan tetap aman.' : 'Aktifkan kembali produk ini agar tampil di toko?' }}');">
                                            @csrf
                                            @method('PATCH')
                                            <button type="submit" class="btn btn-sm {{ $p->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }} rounded-0 text-nowrap" title="{{ $p->is_active ? 'Disable Produk (memiliki riwayat pesanan)' : 'Aktifkan Kembali Produk' }}">
                                                <i class="bi {{ $p->is_active ? 'bi-slash-circle' : 'bi-check-circle' }} me-1"></i>{{ $p->is_active ? 'Disable' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @else
                                        <form action="{{ route('admin.products.destroy', $p->id) }}" method="POST" onsubmit="return confirm('Hapus produk ini?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-0" title="Hapus Produk"><i class="bi bi-trash"></i></button>
                                        </form>
                                    @endif
                                @else
                                    <form action="{{ route('admin.products.stock', $p->id) }}" method="POST" class="d-flex gap-1">
                                        @csrf
                                        @method('PUT')
                                        <input type="number" name="stock" value="{{ $p->stock }}" min="0" required aria-label="Stok {{ $p->name }}" class="form-control form-control-sm rounded-0" style="width: 85px;">
                                        <button type="submit" class="btn btn-sm btn-outline-primary rounded-0" title="Simpan stok"><i class="bi bi-check-lg"></i></button>
                                    </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="text-center py-4 text-muted">Produk tidak ditemukan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@foreach($products as $p)
<div class="modal fade" id="detailProduct{{ $p->id }}" tabindex="-1" aria-labelledby="detailProductTitle{{ $p->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-0">
            <div class="modal-header">
                <h5 class="modal-title font-display" id="detailProductTitle{{ $p->id }}">DETAIL PRODUK</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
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
                <a href="{{ route('shop.product', $p->id) }}" target="_blank" rel="noopener noreferrer" class="btn btn-ht-outline rounded-0">LIHAT DI TOKO</a>
                @if(auth()->user()->isOwner())
                    <button type="button" class="btn btn-ht-primary rounded-0" data-bs-dismiss="modal" data-bs-toggle="modal" data-bs-target="#editProduct{{ $p->id }}">EDIT PRODUK</button>
                @endif
            </div>
        </div>
    </div>
</div>
@if(auth()->user()->isOwner())
<div class="modal fade" id="editProduct{{ $p->id }}" tabindex="-1" aria-labelledby="editProductTitle{{ $p->id }}" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-0">
            <form action="{{ route('admin.products.update', $p->id) }}" method="POST" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title font-display" id="editProductTitle{{ $p->id }}">EDIT PRODUK</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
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
@endif
@endforeach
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
