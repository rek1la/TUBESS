@extends('layouts.pelanggan')

@section('title', 'Beranda')

@section('content')
@php
    $warnaStatus = [
        'menunggu'     => 'bg-amber-100 text-amber-800',
        'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses'     => 'bg-indigo-100 text-indigo-800',
        'siap_diambil' => 'bg-teal-100 text-teal-800',
        'diantar'      => 'bg-violet-100 text-violet-800',
        'selesai'      => 'bg-green-100 text-green-800',
        'dibatalkan'   => 'bg-red-100 text-red-800',
    ];
@endphp

{{-- Sapaan + dua tombol utama --}}
<div class="rounded-2xl bg-stone-900 p-6 text-white">
    <p class="text-sm text-stone-400">{{ $hariIni->translatedFormat('l, d F Y') }}</p>
    <h1 class="mt-1 text-2xl font-bold">Halo, {{ auth()->user()->name }}!</h1>
    <p class="mt-1 text-stone-300">Mau pesan apa hari ini?</p>
    <div class="mt-5 grid gap-3 sm:grid-cols-2">
        <a href="{{ route('pelanggan.pesan.index') }}" class="rounded-xl bg-orange-600 p-4 hover:bg-orange-700">
            <p class="font-semibold">Pesan untuk hari ini</p>
            <p class="text-sm text-orange-100">Pilih dari menu hari ini</p>
        </a>
        <a href="{{ route('pelanggan.preorder.index') }}" class="rounded-xl bg-stone-800 p-4 hover:bg-stone-700">
            <p class="font-semibold">Pre-order</p>
            <p class="text-sm text-stone-400">Untuk 3–14 hari lagi, minimal 5 menu</p>
        </a>
    </div>
</div>

{{-- Pesanan yang sedang berjalan --}}
@if ($pesananAktif->isNotEmpty())
    <h2 class="mt-8 font-semibold text-stone-900">Pesanan berjalan</h2>
    <div class="mt-3 grid gap-3 sm:grid-cols-2">
        @foreach ($pesananAktif as $order)
            <a href="{{ route('pelanggan.pesanan.show', $order) }}" class="block rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-orange-200">
                <div class="flex items-start justify-between gap-2">
                    <div>
                        <p class="font-semibold">{{ $order->type === 'preorder' ? 'Pre-order' : 'Pesanan harian' }}</p>
                        <p class="text-xs text-stone-500">{{ $order->code }} · kirim {{ $order->delivery_date->translatedFormat('D, d M') }}</p>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
                </div>
                <p class="mt-2 text-sm text-stone-600">
                    @foreach ($order->items as $item)
                        {{ $item->qty }}× {{ $item->menu->name }}{{ $loop->last ? '' : ',' }}
                    @endforeach
                </p>
                <p class="mt-2 text-sm font-semibold">
                    @if ($order->shipping_fee === null)
                        Rp {{ number_format($order->total, 0, ',', '.') }} <span class="font-normal text-amber-700">+ ongkir menunggu dicek</span>
                    @else
                        Rp {{ number_format($order->total, 0, ',', '.') }}
                    @endif
                </p>
            </a>
        @endforeach
    </div>
@endif

{{-- Menu hari ini --}}
<div class="mt-8 flex items-baseline justify-between">
    <h2 class="font-semibold text-stone-900">Menu hari ini</h2>
    <a href="{{ route('pelanggan.pesan.index') }}" class="text-sm font-semibold text-orange-700 hover:underline">Pesan sekarang</a>
</div>
<div class="mt-3 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-4">
    @forelse ($menuHariIni as $menu)
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <p class="text-xs text-stone-500">{{ $menu->category->name }}</p>
            <p class="mt-1 font-medium leading-snug">{{ $menu->name }}</p>
            <p class="mt-2 text-sm font-semibold text-orange-700">Rp {{ number_format($menu->price, 0, ',', '.') }}</p>
        </div>
    @empty
        <p class="col-span-full rounded-xl bg-white p-6 text-center text-sm text-stone-500">Menu hari ini belum diatur. Coba cek lagi nanti, atau buat pre-order.</p>
    @endforelse
</div>

{{-- Riwayat --}}
<h2 class="mt-8 font-semibold text-stone-900">Riwayat terakhir</h2>
<div class="mt-3 overflow-hidden rounded-xl bg-white shadow-sm">
    @forelse ($riwayat as $order)
        <div class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-3 text-sm last:border-0">
            <div>
                <p class="font-medium">{{ $order->delivery_date->translatedFormat('d M Y') }}</p>
                <p class="text-xs text-stone-500">{{ $order->code }} · {{ $order->items_sum_qty }} item</p>
            </div>
            <div class="text-right">
                <p class="font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</p>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
            </div>
        </div>
    @empty
        <p class="p-6 text-center text-sm text-stone-500">Belum ada riwayat pesanan.</p>
    @endforelse
</div>
@endsection
