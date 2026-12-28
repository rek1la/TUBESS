@extends('layouts.pelanggan')

@section('title', 'Pesanan Saya')

@section('content')
@php
    $warnaStatus = [
        'menunggu' => 'bg-amber-100 text-amber-800', 'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses' => 'bg-indigo-100 text-indigo-800', 'siap_diambil' => 'bg-teal-100 text-teal-800',
        'diantar' => 'bg-violet-100 text-violet-800', 'selesai' => 'bg-green-100 text-green-800',
        'dibatalkan' => 'bg-red-100 text-red-800',
    ];
    $filter = ['' => 'Semua', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai', 'dibatalkan' => 'Dibatalkan'];
@endphp

<h1 class="mb-4 text-2xl font-bold text-stone-900">Pesanan saya</h1>

<div class="mb-4 flex gap-2 overflow-x-auto text-sm whitespace-nowrap">
    @foreach ($filter as $nilai => $label)
        <a href="{{ route('pelanggan.pesanan.index', $nilai ? ['status' => $nilai] : []) }}"
           class="rounded-full px-3 py-1.5 {{ (string) $status === (string) $nilai ? 'bg-stone-900 text-white' : 'bg-white text-stone-700 hover:bg-stone-200' }}">{{ $label }}</a>
    @endforeach
</div>

<div class="overflow-hidden rounded-xl bg-white shadow-sm">
    @forelse ($orders as $order)
        <a href="{{ route('pelanggan.pesanan.show', $order) }}" class="flex items-center justify-between gap-3 border-b border-stone-100 px-4 py-3 last:border-0 hover:bg-stone-50">
            <div class="min-w-0">
                <p class="font-medium text-stone-900">{{ $order->type === 'preorder' ? 'Pre-order' : 'Pesanan harian' }} · {{ $order->delivery_date->translatedFormat('d M Y') }}</p>
                <p class="text-xs text-stone-500">{{ $order->code }} · {{ $order->items_sum_qty }} porsi</p>
            </div>
            <div class="shrink-0 text-right">
                <p class="text-sm font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}{{ $order->shipping_fee === null ? ' + ongkir' : '' }}</p>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
            </div>
        </a>
    @empty
        <div class="p-10 text-center text-sm text-stone-500">
            Belum ada pesanan.
            <a href="{{ route('pelanggan.pesan.index') }}" class="font-semibold text-orange-700 hover:underline">Pesan sekarang</a>
        </div>
    @endforelse
</div>

<div class="mt-4">{{ $orders->links() }}</div>
@endsection
