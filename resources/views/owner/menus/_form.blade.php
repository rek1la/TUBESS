{{-- Form yang sama dipakai untuk tambah dan ubah menu --}}
@php
    $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200';
@endphp

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    <div class="space-y-4 rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <div>
            <label for="name" class="block text-sm font-medium text-stone-700">Nama menu</label>
            <input id="name" name="name" type="text" value="{{ old('name', $menu->name) }}" placeholder="contoh: Nasi Ayam Geprek" class="{{ $kelasInput }}">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
            <div>
                <label for="category_id" class="block text-sm font-medium text-stone-700">Kategori</label>
                <select id="category_id" name="category_id" class="{{ $kelasInput }}">
                    <option value="">Pilih kategori</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('category_id', $menu->category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('category_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-stone-500">Kategori belum ada? <a href="{{ route('owner.categories.index') }}" class="font-semibold text-orange-700 hover:underline">Tambah kategori</a></p>
            </div>

            <div>
                <label for="price" class="block text-sm font-medium text-stone-700">Harga (Rp)</label>
                <input id="price" name="price" type="number" min="500" step="500" value="{{ old('price', $menu->price) }}" placeholder="18000" class="{{ $kelasInput }}">
                @error('price') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            </div>
        </div>

        <div>
            <label for="description" class="block text-sm font-medium text-stone-700">Deskripsi <span class="font-normal text-stone-400">(opsional)</span></label>
            <textarea id="description" name="description" rows="3" placeholder="contoh: Ayam goreng tepung dengan sambal bawang" class="{{ $kelasInput }}">{{ old('description', $menu->description) }}</textarea>
            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>

        <label class="flex items-center gap-2 text-sm text-stone-700">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $menu->is_active)) class="h-4 w-4 accent-orange-600">
            Menu aktif (bisa dipilih untuk menu harian dan pre-order)
        </label>
    </div>

    {{-- Foto --}}
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm font-medium text-stone-700">Foto <span class="font-normal text-stone-400">(opsional)</span></p>
        <img id="preview-foto" src="{{ $menu->photoUrl() }}" alt="Pratinjau foto"
             class="mt-2 aspect-square w-full rounded-lg object-cover {{ $menu->photoUrl() ? '' : 'hidden' }}">
        <div id="kosong-foto" class="mt-2 flex aspect-square w-full items-center justify-center rounded-lg border-2 border-dashed border-stone-300 text-sm text-stone-400 {{ $menu->photoUrl() ? 'hidden' : '' }}">Belum ada foto</div>

        <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp"
               class="mt-3 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-stone-200">
        <p class="mt-1 text-xs text-stone-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
        @error('photo') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror

        @if ($menu->photo)
            <label class="mt-3 flex items-center gap-2 text-sm text-stone-600">
                <input type="checkbox" name="hapus_foto" value="1" class="h-4 w-4 accent-red-600">
                Hapus foto ini
            </label>
        @endif
    </div>
</div>

<div class="mt-6 flex gap-3">
    <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan</button>
    <a href="{{ route('owner.menus.index') }}" class="rounded-lg border border-stone-300 px-5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Batal</a>
</div>

<script>
    // Tampilkan pratinjau foto begitu file dipilih
    document.getElementById('photo').addEventListener('change', function (event) {
        var file = event.target.files[0];
        if (!file) return;
        var gambar = document.getElementById('preview-foto');
        gambar.src = URL.createObjectURL(file);
        gambar.classList.remove('hidden');
        document.getElementById('kosong-foto').classList.add('hidden');
    });
</script>
