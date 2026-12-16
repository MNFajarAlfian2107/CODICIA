@extends('layouts.admin')

@section('content')
<h1>{{ $product->exists ? 'Edit produk' : 'Tambah produk' }}</h1>

<form method="post" enctype="multipart/form-data" class="panel form-stack narrow"
      action="{{ $product->exists ? route('admin.update', $product) : route('admin.store') }}">
    @csrf
    @if($product->exists) @method('PATCH') @endif

    <label>Nama produk
        <input name="name" value="{{ old('name', $product->name) }}" required>
    </label>

    <label>Kategori
        <select name="category">
            @foreach(\App\Models\Product::CATEGORIES as $key => $name)
                <option value="{{ $key }}" @selected(old('category', $product->category) === $key)>{{ $name }}</option>
            @endforeach
        </select>
    </label>

    <div class="form-two">
        <label>Harga
            <input type="number" name="price" value="{{ old('price', $product->price) }}" min="1" required>
        </label>
        <label>Harga lama
            <input type="number" name="old_price" value="{{ old('old_price', $product->old_price) }}">
        </label>
    </div>

    <div class="form-two">
        <label>Ukuran (pisahkan koma)
            <input name="sizes" value="{{ old('sizes', $product->sizes ?? 'S,M,L,XL') }}" required>
        </label>
        <label>Stok
            <input type="number" name="stock" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
        </label>
    </div>

    <label>Berat (gram) — dipakai untuk menghitung ongkir
        <input type="number" name="weight" min="1" max="50000" value="{{ old('weight', $product->weight ?? 300) }}" required>
    </label>

    <label>Badge
        <input name="badge" value="{{ old('badge', $product->badge) }}">
    </label>

    <label>Deskripsi
        <textarea name="description">{{ old('description', $product->description) }}</textarea>
    </label>

    <fieldset style="border:0;padding:0;display:grid;gap:10px">
        <legend><b>Foto produk</b></legend>

        <div style="display:flex;gap:14px;flex-wrap:wrap;align-items:flex-start">
            @if($product->exists)
                <figure style="margin:0">
                    <img class="edit-preview" src="{{ $product->imageUrl() }}" alt="Foto saat ini"
                         style="max-width:160px;border-radius:10px">
                    <figcaption class="muted tiny">Foto saat ini</figcaption>
                </figure>
            @endif

            <figure id="foto-baru-wrap" style="margin:0" hidden>
                <img id="foto-baru" alt="Pratinjau foto baru" style="max-width:160px;border-radius:10px">
                <figcaption class="muted tiny">Pratinjau foto baru</figcaption>
            </figure>
        </div>

        <label>{{ $product->exists ? 'Ganti foto (opsional)' : 'Unggah foto' }}
            <input type="file" name="image" id="foto-input"
                   accept="image/jpeg,image/png,image/webp" @required(!$product->exists)>
        </label>
        <small class="muted tiny">Format JPG, PNG, atau WebP. Maksimal 3 MB.</small>
    </fieldset>

    <label class="check">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->exists ? $product->is_active : true))>
        Tampilkan di toko
    </label>

    <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center">
        <button class="btn yellow" type="submit">Simpan produk</button>

        @if($product->exists && $product->image)
            {{-- Tombol ini mengirim form terpisah di bawah (tidak boleh form bersarang). --}}
            <button class="btn outline" type="submit" form="hapus-foto">Hapus foto</button>
        @endif

        <a href="{{ route('admin.products') }}">Batal</a>
    </div>
</form>

@if($product->exists && $product->image)
    <form id="hapus-foto" method="post" action="{{ route('admin.image.destroy', $product) }}"
          onsubmit="return confirm('Hapus foto produk ini? Produk akan memakai gambar bawaan sampai foto baru diunggah.');">
        @csrf
        @method('DELETE')
    </form>
@endif

<script>
document.getElementById('foto-input')?.addEventListener('change', function (event) {
    const file = event.target.files[0];
    const wrap = document.getElementById('foto-baru-wrap');
    const img = document.getElementById('foto-baru');

    if (!file) {
        wrap.hidden = true;
        return;
    }

    img.src = URL.createObjectURL(file);
    wrap.hidden = false;
});
</script>
@endsection
