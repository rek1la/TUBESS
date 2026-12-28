@extends('layouts.pelanggan')

@section('title', $jenis === 'preorder' ? 'Pre-order' : 'Pesan Menu Hari Ini')

@section('content')
@php
    $po = $jenis === 'preorder';
    $ruteKeranjang = $po ? route('pelanggan.preorder.keranjang') : route('pelanggan.keranjang.index');
    $ruteTambah = $po ? route('pelanggan.preorder.tambah') : route('pelanggan.pesan.tambah');
@endphp
<div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between">
    <div>
        @if ($po)
            <h1 class="text-2xl font-bold text-stone-900">Pre-order</h1>
            <p class="text-sm text-stone-500">Pesan untuk 3–14 hari ke depan · minimal {{ \App\Services\KeranjangPreOrder::MINIMAL_MENU }} menu · tanggal kirim dipilih saat checkout</p>
        @else
            <h1 class="text-2xl font-bold text-stone-900">Menu hari ini</h1>
            <p class="text-sm text-stone-500">
                {{ now()->translatedFormat('l, d F Y') }}
                @if ($jamBatas) · pesan paling lambat jam {{ $jamBatas }} @endif
                · <a href="{{ route('pelanggan.preorder.index') }}" class="font-semibold text-orange-700 hover:underline">Mau pesan untuk hari lain? Pre-order</a>
            </p>
        @endif
    </div>
    @if ($jumlahDiKeranjang)
        <a href="{{ $ruteKeranjang }}" class="inline-flex w-fit items-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">
            Lihat keranjang{{ $po ? ' pre-order' : '' }} ({{ $jumlahDiKeranjang }} porsi) →
        </a>
    @endif
</div>

@if ($ditutup)
    <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900">
        <p class="font-semibold">Pesanan hari ini sudah ditutup (batas jam {{ $jamBatas }}).</p>
        <p class="mt-1">Kamu masih bisa membuat pre-order untuk 3–14 hari ke depan.</p>
    </div>
@endif

@error('menu_id') <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div> @enderror
@error('qty') <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div> @enderror

@forelse ($menusPerKategori as $kategori => $menus)
    <h2 class="mt-6 mb-3 text-sm font-semibold uppercase tracking-wide text-stone-500 first:mt-0">{{ $kategori }}</h2>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
        @foreach ($menus as $menu)
            <div class="flex flex-col overflow-hidden rounded-xl bg-white shadow-sm">
                @if ($menu->photoUrl())
                    <img src="{{ $menu->photoUrl() }}" alt="{{ $menu->name }}" class="aspect-[4/3] w-full object-cover">
                @else
                    <div class="flex h-20 w-full items-center justify-center bg-orange-50 text-3xl font-bold text-orange-300">{{ mb_substr($menu->name, 0, 1) }}</div>
                @endif

                <div class="flex flex-1 flex-col p-4">
                    <p class="font-semibold text-stone-900">{{ $menu->name }}</p>
                    @if ($menu->description)
                        <p class="mt-1 text-sm text-stone-500">{{ $menu->description }}</p>
                    @endif
                    <p class="mt-2 font-semibold text-orange-700">Rp {{ number_format($menu->price, 0, ',', '.') }}</p>

                    @unless ($ditutup)
                        <form method="POST" action="{{ $ruteTambah }}" class="mt-auto pt-4">
                            @csrf
                            <input type="hidden" name="menu_id" value="{{ $menu->id }}">

                            <details class="group mb-3 text-sm">
                                <summary class="cursor-pointer list-none text-stone-600 hover:text-stone-900">
                                    <span class="group-open:hidden">+ Request pedas / sambal / catatan</span>
                                    <span class="hidden group-open:inline">− Tutup request</span>
                                </summary>
                                <div class="mt-3 space-y-2">
                                    <input type="text" name="spice_request" maxlength="50" placeholder="Request pedas, mis. tidak pedas / pedas banget"
                                           class="block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500">
                                    <label class="flex items-center gap-2 text-stone-700">
                                        <input type="checkbox" name="sambal_separate" value="1" class="h-4 w-4 accent-orange-600">
                                        Sambal dipisah
                                    </label>
                                    <input type="text" name="note" maxlength="150" placeholder="Catatan lain (opsional)"
                                           class="block w-full rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500">
                                </div>
                            </details>

                            <div class="flex gap-2">
                                <input type="number" name="qty" value="1" min="1" max="999" aria-label="Jumlah porsi"
                                       class="w-20 rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500">
                                <button type="submit" class="flex-1 rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah ke keranjang</button>
                            </div>
                        </form>
                    @endunless
                </div>
            </div>
        @endforeach
    </div>
@empty
    <div class="rounded-xl bg-white p-10 text-center shadow-sm">
        <p class="font-semibold text-stone-900">{{ $po ? 'Belum ada menu yang bisa dipesan.' : 'Menu hari ini belum diatur.' }}</p>
        <p class="mt-1 text-sm text-stone-500">Coba cek lagi nanti, atau tanya langsung ke kedai.</p>
    </div>
@endforelse

<div class="mt-8 rounded-xl border border-dashed border-stone-300 p-4 text-center text-sm text-stone-600">
    Menu yang kamu mau tidak ada?
    <a href="https://wa.me/{{ $nomorWa }}?text={{ rawurlencode($po ? 'Halo, saya mau pre-order menu yang tidak ada di daftar.' : 'Halo, saya mau tanya menu yang tidak ada di daftar hari ini.') }}" target="_blank" rel="noopener"
       class="font-semibold text-green-700 hover:underline">Chat kedai lewat WhatsApp</a>
</div>
@endsection
