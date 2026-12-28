@extends('layouts.panel')

@section('title', $method->exists ? 'Ubah Metode Pembayaran' : 'Tambah Metode Pembayaran')

@section('content')
@php
    $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200';
    $tipe = old('type', $method->type);
@endphp

<a href="{{ route('owner.master.pembayaran.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Metode Pembayaran</a>
<h1 class="mt-1 mb-6 text-2xl font-bold text-stone-900">{{ $method->exists ? 'Ubah metode: ' . $method->name : 'Tambah metode pembayaran' }}</h1>

<form method="POST" enctype="multipart/form-data" id="form-metode"
      action="{{ $method->exists ? route('owner.master.pembayaran.update', $method) : route('owner.master.pembayaran.store') }}"
      class="max-w-xl space-y-4 rounded-xl bg-white p-5 shadow-sm">
    @csrf
    @if ($method->exists) @method('PUT') @endif

    <div>
        <p class="text-sm font-medium text-stone-700">Jenis</p>
        <div class="mt-1 grid grid-cols-3 gap-2">
            @foreach (\App\Models\PaymentMethod::JENIS as $kode => $label)
                <label class="cursor-pointer rounded-lg border-2 border-stone-200 p-2 text-center text-sm has-checked:border-orange-500 has-checked:bg-orange-50">
                    <input type="radio" name="type" value="{{ $kode }}" @checked($tipe === $kode) class="sr-only"> {{ $label }}
                </label>
            @endforeach
        </div>
        @error('type') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama yang tampil ke pelanggan</label>
        <input id="name" name="name" type="text" value="{{ old('name', $method->name) }}" placeholder="contoh: Transfer BCA" class="{{ $kelasInput }}">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div data-untuk="transfer">
        <label for="account_number" class="block text-sm font-medium text-stone-700">No. rekening (beserta atas nama)</label>
        <input id="account_number" name="account_number" type="text" value="{{ old('account_number', $method->account_number) }}" placeholder="1234567890 a.n. Mama Iqbal" class="{{ $kelasInput }}">
        @error('account_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <div data-untuk="qris">
        <p class="text-sm font-medium text-stone-700">Gambar kode QRIS</p>
        @if ($method->qrisUrl())
            <img src="{{ $method->qrisUrl() }}" alt="QRIS sekarang" class="mt-2 h-40 w-40 rounded-lg border border-stone-200 object-contain">
            <p class="mt-1 text-xs text-stone-500">Upload gambar baru hanya kalau mau mengganti.</p>
        @endif
        <input name="qris_image" type="file" accept="image/jpeg,image/png,image/webp"
               class="mt-2 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-medium">
        @error('qris_image') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>

    <label class="flex items-center gap-2 text-sm text-stone-700">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $method->is_active)) class="h-4 w-4 accent-orange-600">
        Aktif (muncul di checkout)
    </label>

    <div class="flex gap-3 pt-2">
        <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan</button>
        <a href="{{ route('owner.master.pembayaran.index') }}" class="rounded-lg border border-stone-300 px-5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Batal</a>
    </div>
</form>

<script>
    // Tampilkan kolom no. rekening / gambar QRIS sesuai jenis yang dipilih
    (function () {
        var form = document.getElementById('form-metode');
        function perbarui() {
            var tipe = (form.querySelector('input[name="type"]:checked') || {}).value;
            form.querySelectorAll('[data-untuk]').forEach(function (el) { el.hidden = el.dataset.untuk !== tipe; });
        }
        form.addEventListener('change', perbarui);
        perbarui();
    })();
</script>
@endsection
