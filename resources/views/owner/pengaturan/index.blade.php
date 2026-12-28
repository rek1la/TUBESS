@extends('layouts.panel')

@section('title', 'Pengaturan Toko')

@section('content')
@php $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200'; @endphp

<h1 class="mb-6 text-2xl font-bold text-stone-900">Pengaturan Toko</h1>

<form method="POST" action="{{ route('owner.pengaturan.update') }}" class="max-w-2xl space-y-6">
    @csrf
    @method('PUT')

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">Identitas</h2>
        <div>
            <label for="nama_toko" class="block text-sm font-medium text-stone-700">Nama toko</label>
            <input id="nama_toko" name="nama_toko" type="text" value="{{ old('nama_toko', $namaToko) }}" class="{{ $kelasInput }}">
            <p class="mt-1 text-xs text-stone-500">Tampil di halaman login, menu samping, halaman pelanggan, dan laporan.</p>
            @error('nama_toko') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="whatsapp" class="block text-sm font-medium text-stone-700">No. WhatsApp kedai</label>
            <input id="whatsapp" name="whatsapp" type="tel" value="{{ old('whatsapp', $whatsapp) }}" placeholder="081234567890" class="{{ $kelasInput }}">
            <p class="mt-1 text-xs text-stone-500">Dipakai tombol "Chat kedai lewat WhatsApp" untuk menu yang tidak ada.</p>
            @error('whatsapp') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </section>

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">Pesanan harian</h2>
        <div>
            <label for="jam_batas_pesan" class="block text-sm font-medium text-stone-700">Jam terakhir pesan harian</label>
            <input id="jam_batas_pesan" name="jam_batas_pesan" type="time" value="{{ old('jam_batas_pesan', $jamBatas) }}" class="{{ $kelasInput }} max-w-40">
            <p class="mt-1 text-xs text-stone-500">Setelah jam ini pelanggan tidak bisa pesan untuk hari ini. Kosongkan kalau tidak ada batas.</p>
            @error('jam_batas_pesan') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </section>

    <section class="space-y-4 rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">Pengantaran</h2>
        <div>
            <p class="text-sm font-medium text-stone-700">Titik lokasi kedai</p>
            <div class="mt-1 grid grid-cols-2 gap-3">
                <input name="latitude" type="text" inputmode="decimal" value="{{ old('latitude', $latitude) }}" placeholder="Latitude" class="{{ $kelasInput }}">
                <input name="longitude" type="text" inputmode="decimal" value="{{ old('longitude', $longitude) }}" placeholder="Longitude" class="{{ $kelasInput }}">
            </div>
            <p class="mt-1 text-xs text-stone-500">Ambil dari Google Maps: klik kanan di lokasi kedai, lalu klik angka koordinatnya. Jarak antar dihitung dari titik ini.</p>
            @error('latitude') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            @error('longitude') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
            <a href="https://www.google.com/maps/search/?api=1&query={{ $latitude }},{{ $longitude }}" target="_blank" rel="noopener" class="mt-1 inline-block text-sm font-semibold text-orange-700 hover:underline">Cek titik sekarang di Maps</a>
        </div>
        <div>
            <label for="batas_antar_gratis_km" class="block text-sm font-medium text-stone-700">Antar gratis sampai (km)</label>
            <input id="batas_antar_gratis_km" name="batas_antar_gratis_km" type="number" min="0" max="50" step="0.5" value="{{ old('batas_antar_gratis_km', $batasGratis) }}" class="{{ $kelasInput }} max-w-40">
            <p class="mt-1 text-xs text-stone-500">Lebih jauh dari ini, ongkir mengikuti tarif ojol dan diisi staf.</p>
            @error('batas_antar_gratis_km') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </section>

    <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Simpan pengaturan</button>
</form>
@endsection
