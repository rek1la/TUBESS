@extends('layouts.panel')

@section('title', 'Dashboard Staf')

@section('content')
@php
    $warnaStatus = [
        'menunggu'     => 'bg-amber-100 text-amber-800',
        'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses'     => 'bg-indigo-100 text-indigo-800',
        'siap_diambil' => 'bg-teal-100 text-teal-800',
        'diantar'      => 'bg-violet-100 text-violet-800',
    ];
    $caraAmbil = [
        'pickup'        => 'Ambil sendiri',
        'kurir_kedai'   => 'Diantar Iqbal',
        'kurir_sendiri' => 'Ojol pelanggan',
    ];
@endphp

<div class="mb-6">
    <h1 class="text-2xl font-bold text-stone-900">Halo, {{ auth()->user()->name }}</h1>
    <p class="text-sm text-stone-500">{{ $hariIni->translatedFormat('l, d F Y') }} · ini pekerjaan hari ini</p>
</div>

{{-- Ringkasan --}}
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="rounded-xl border-l-4 border-amber-400 bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Perlu dikonfirmasi</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">{{ $ringkasan['menunggu'] }}</p>
    </div>
    <div class="rounded-xl border-l-4 border-indigo-400 bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Sedang dikerjakan</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">{{ $ringkasan['dikerjakan'] }}</p>
    </div>
    <div class="rounded-xl border-l-4 border-teal-400 bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Siap / sedang diantar</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">{{ $ringkasan['siap'] }}</p>
    </div>
    <div class="rounded-xl border-l-4 border-green-500 bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Selesai hari ini</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">{{ $ringkasan['selesai'] }}</p>
    </div>
</div>

{{-- Ongkir yang harus dicek --}}
@if ($perluCekOngkir->isNotEmpty())
    <div class="mt-6 rounded-xl border border-amber-300 bg-amber-50 p-5">
        <h2 class="font-semibold text-amber-900">Cek ongkir dulu ({{ $perluCekOngkir->count() }})</h2>
        <p class="mt-1 text-sm text-amber-800">Jarak di atas 3 km. Cek tarif di aplikasi ojol, isi ongkirnya, baru konfirmasi pesanan.</p>
        <div class="mt-3 divide-y divide-amber-200">
            @foreach ($perluCekOngkir as $order)
                <div class="flex flex-wrap items-center justify-between gap-2 py-2 text-sm">
                    <div>
                        <span class="font-semibold text-amber-900">{{ $order->code }}</span>
                        <span class="text-amber-800">· {{ $order->user->name }} · {{ number_format($order->distance_km, 1, ',', '.') }} km · kirim {{ $order->delivery_date->translatedFormat('d M') }}</span>
                    </div>
                    <a href="{{ route('kelola.pesanan.show', $order) }}" class="rounded-lg bg-amber-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-amber-700">Isi ongkir</a>
                </div>
            @endforeach
        </div>
    </div>
@endif

<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
    {{-- Pesanan hari ini --}}
    <div class="rounded-xl bg-white p-5 shadow-sm xl:col-span-2">
        <div class="flex items-baseline justify-between">
            <h2 class="font-semibold text-stone-900">Pesanan hari ini yang belum selesai</h2>
            <span class="text-sm text-stone-500">{{ $pesananHariIni->count() }} pesanan</span>
        </div>
        <div class="mt-4 space-y-3">
            @forelse ($pesananHariIni as $order)
                <div class="rounded-lg border border-stone-200 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <a href="{{ route('kelola.pesanan.show', $order) }}" class="font-semibold text-stone-900 hover:text-orange-700">{{ $order->user->name }} <span class="font-normal text-stone-500">· {{ $order->code }}</span></a>
                            <p class="text-xs text-stone-500">{{ $caraAmbil[$order->pickup_method] }} · {{ $order->payment_status === 'lunas' ? 'Lunas' : 'Belum bayar' }}</p>
                        </div>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
                    </div>
                    <ul class="mt-3 space-y-1 text-sm">
                        @foreach ($order->items as $item)
                            <li>
                                <span class="font-medium">{{ $item->qty }}×</span> {{ $item->menu->name }}
                                @if ($item->spice_request)
                                    <span class="text-orange-700">· {{ $item->spice_request }}</span>
                                @endif
                                @if ($item->sambal_separate)
                                    <span class="text-stone-500">· sambal dipisah</span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @empty
                <p class="py-6 text-center text-sm text-stone-500">Belum ada pesanan untuk hari ini.</p>
            @endforelse
        </div>
    </div>

    {{-- Antar hari ini --}}
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">Antar hari ini</h2>
        <p class="text-xs text-stone-500">Urut dari yang terdekat</p>
        <ol class="mt-4 space-y-3">
            @forelse ($antarHariIni as $order)
                <li class="flex gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-stone-100 text-xs font-bold text-stone-600">{{ $loop->iteration }}</span>
                    <div class="min-w-0 flex-1 text-sm">
                        <p class="font-medium">{{ $order->user->name }} <span class="text-stone-500">· {{ number_format($order->distance_km, 1, ',', '.') }} km</span></p>
                        <p class="truncate text-xs text-stone-500">{{ $order->address }}</p>
                        <a href="https://www.google.com/maps/search/?api=1&query={{ $order->latitude }},{{ $order->longitude }}" target="_blank" class="text-xs font-semibold text-orange-700 hover:underline">Buka di Maps</a>
                    </div>
                </li>
            @empty
                <li class="text-sm text-stone-500">Tidak ada pesanan antar hari ini.</li>
            @endforelse
        </ol>
    </div>
</div>
@endsection
