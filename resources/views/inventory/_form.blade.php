{{--
    Isian data barang. Dipakai oleh inventory/create dan inventory/edit.
    $product berisi barang saat mengubah, null saat menambah.
--}}
@php($product = $product ?? null)
@php($currentType = old('unit_type', $product->unit_type ?? 'integer'))

<div class="flex flex-col gap-6">
    <fieldset class="grid sm:grid-cols-2 gap-4">
        <legend class="card-title mb-3">Data barang</legend>

        <div class="field sm:col-span-2">
            <label for="name" class="label">Nama barang</label>
            <input type="text" id="name" name="name" value="{{ old('name', $product->name ?? '') }}" required
                   placeholder="Contoh: Kopi bubuk 200 gram" class="input @error('name') input-error @enderror">
            @error('name') <p class="error-text">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="sku" class="label">Kode barang <span class="text-subtle font-normal">(boleh kosong)</span></label>
            <input type="text" id="sku" name="sku" value="{{ old('sku', $product->sku ?? '') }}"
                   placeholder="Kode di label atau barcode" class="input @error('sku') input-error @enderror">
            @error('sku') <p class="error-text">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="category" class="label">Kategori</label>
            <input type="text" id="category" name="category" value="{{ old('category', $product->category ?? '') }}"
                   placeholder="Contoh: Makanan, Minuman, Pakaian" list="daftar-kategori" class="input">
            <datalist id="daftar-kategori">
                @foreach (\App\Models\Product::kategori() as $kategori)<option value="{{ $kategori }}">@endforeach
            </datalist>
        </div>

        <div class="field sm:col-span-2">
            <label for="description" class="label">Keterangan <span class="text-subtle font-normal">(boleh kosong)</span></label>
            <textarea id="description" name="description" rows="2" class="input h-auto py-2">{{ old('description', $product->description ?? '') }}</textarea>
        </div>

        <div class="field sm:col-span-2">
            <label for="image" class="label">Foto barang <span class="text-subtle font-normal">(boleh kosong)</span></label>
            <input type="file" id="image" name="image" accept="image/*"
                   class="input h-auto py-1.5 file:mr-3 file:py-1 file:px-3 file:rounded-md file:border-0 file:bg-surface-2 file:text-ink file:text-sm">
            @if ($product?->image)
                <p class="hint">Foto lama diganti kalau Anda memilih foto baru.</p>
            @endif
            @error('image') <p class="error-text">{{ $message }}</p> @enderror
        </div>
    </fieldset>

    <fieldset class="grid sm:grid-cols-2 gap-4 border-t border-line">
        <legend class="card-title mb-3 pt-6">Harga</legend>

        <div class="field">
            <label for="price" class="label">Harga jual (Rp)</label>
            <input type="number" id="price" name="price" value="{{ old('price', $product ? (float) $product->price : '') }}" min="0" step="1" required
                   class="input money @error('price') input-error @enderror">
            @error('price') <p class="error-text">{{ $message }}</p> @enderror
        </div>

        <div class="field">
            <label for="cost_price" class="label">Harga beli dari pemasok (Rp)</label>
            <input type="number" id="cost_price" name="cost_price" value="{{ old('cost_price', $product ? (float) $product->cost_price : 0) }}" min="0" step="1" class="input money">
            <p class="hint">Dipakai untuk menghitung nilai stok dan laba.</p>
        </div>
    </fieldset>

    <fieldset class="grid sm:grid-cols-2 gap-4 border-t border-line">
        <legend class="card-title mb-3 pt-6">Stok</legend>

        <div class="field">
            <label for="unit" class="label">Satuan</label>
            <input type="text" id="unit" name="unit" value="{{ old('unit', $product->unit ?? '') }}" placeholder="Contoh: meter, lembar, kg, pcs" required class="input">
        </div>

        <div class="field">
            <label for="unit_type" class="label">Cara menghitung jumlah</label>
            <select id="unit_type" name="unit_type" required class="input">
                <option value="integer" @selected($currentType === 'integer')>Angka bulat (contoh: 3 lembar)</option>
                <option value="decimal" @selected($currentType === 'decimal')>Boleh pecahan (contoh: 2,5 meter)</option>
            </select>
        </div>

        <div class="field">
            <label for="stock" class="label">{{ $product ? 'Sisa stok sekarang' : 'Stok awal' }}</label>
            <input type="number" id="stock" name="stock" value="{{ old('stock', $product ? (float) $product->stock : 0) }}" min="0" step="0.01" required class="input money">
            @error('stock') <p class="error-text">{{ $message }}</p> @enderror
            @if ($product)
                <input type="hidden" name="stock_awal" value="{{ old('stock_awal', (float) $product->stock) }}">
                <p class="hint">Kalau angka ini diubah, perubahannya dicatat di riwayat stok sebagai penyesuaian.</p>
            @endif
        </div>

        <div class="field">
            <label for="min_stock" class="label">Batas stok menipis</label>
            <input type="number" id="min_stock" name="min_stock" value="{{ old('min_stock', $product ? (float) $product->min_stock : 0) }}" min="0" step="0.01" required class="input money">
            <p class="hint">Barang ditandai "Menipis" saat sisa stok sama dengan atau di bawah angka ini.</p>
        </div>

        <label class="sm:col-span-2 flex items-center gap-2 text-sm cursor-pointer select-none">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active ?? true)) class="w-4 h-4 accent-[var(--c-brand)]">
            Tampilkan di Kasir (barang masih dijual)
        </label>
    </fieldset>
</div>
