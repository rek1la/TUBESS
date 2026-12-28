@extends('layouts.panel')

@section('title', 'Dashboard')

@section('content')
@php
    // Warna label status
    $warnaStatus = [
        'menunggu'     => 'bg-amber-100 text-amber-800',
        'dikonfirmasi' => 'bg-sky-100 text-sky-800',
        'diproses'     => 'bg-indigo-100 text-indigo-800',
        'siap_diambil' => 'bg-teal-100 text-teal-800',
        'diantar'      => 'bg-violet-100 text-violet-800',
        'selesai'      => 'bg-green-100 text-green-800',
        'dibatalkan'   => 'bg-red-100 text-red-800',
    ];
    $maxOmzet = max(1, $omzet7Hari->max('omzet'));
    $maxStatus = max(1, $perStatus->max('jumlah'));
    $selisih = $pesananHariIni - $pesananKemarin;
@endphp

{{-- Judul --}}
<div class="mb-6 flex flex-col gap-1 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Dashboard</h1>
        <p class="text-sm text-stone-500">{{ $hariIni->translatedFormat('l, d F Y') }}</p>
    </div>
    <a href="{{ route('owner.daily-menus.index') }}" class="inline-flex w-fit items-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">Atur menu hari ini</a>
</div>

{{-- Peringatan ongkir yang belum dicek --}}
@if ($perluCekOngkir->isNotEmpty())
    <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4">
        <p class="font-semibold text-amber-900">{{ $perluCekOngkir->count() }} pesanan antar di atas 3 km menunggu ongkir</p>
        <p class="mt-1 text-sm text-amber-800">Cek tarif di aplikasi ojol, isi ongkirnya, lalu konfirmasi pesanan.</p>
        <ul class="mt-3 space-y-1 text-sm text-amber-900">
            @foreach ($perluCekOngkir as $order)
                <li><a href="{{ route('kelola.pesanan.show', $order) }}" class="font-medium underline">{{ $order->code }}</a> · {{ $order->user->name }} · {{ number_format($order->distance_km, 1, ',', '.') }} km · kirim {{ $order->delivery_date->translatedFormat('d M') }}</li>
            @endforeach
        </ul>
    </div>
@endif

{{-- Kartu ringkasan --}}
<div class="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Pesanan hari ini</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">{{ $pesananHariIni }}</p>
        <p class="mt-1 text-xs {{ $selisih >= 0 ? 'text-green-700' : 'text-red-700' }}">
            {{ $selisih >= 0 ? '+' : '' }}{{ $selisih }} dari kemarin ({{ $pesananKemarin }})
        </p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Omzet hari ini</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">Rp {{ number_format($omzetHariIni, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-stone-500">dari pesanan yang sudah lunas</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Omzet bulan ini</p>
        <p class="mt-2 text-3xl font-bold text-stone-900">Rp {{ number_format($omzetBulanIni, 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-stone-500">{{ $hariIni->translatedFormat('F Y') }}</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Belum lunas</p>
        <p class="mt-2 text-3xl font-bold text-red-700">{{ $belumLunas->count() }}</p>
        <p class="mt-1 text-xs text-stone-500">total Rp {{ number_format($belumLunas->sum('total'), 0, ',', '.') }}</p>
    </div>
</div>

{{-- Grafik omzet + status pesanan hari ini --}}
<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm xl:col-span-2">
        <h2 class="font-semibold text-stone-900">Omzet 7 hari terakhir</h2>
        <div class="mt-6 flex h-48 items-end gap-3">
            @foreach ($omzet7Hari as $hari)
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-2">
                    <span class="text-[11px] text-stone-500">{{ number_format($hari['omzet'] / 1000, 0, ',', '.') }}rb</span>
                    <div class="w-full rounded-t-md {{ $loop->last ? 'bg-orange-600' : 'bg-orange-300' }}"
                         style="height: {{ round($hari['omzet'] / $maxOmzet * 100) }}%"></div>
                </div>
            @endforeach
        </div>
        <div class="mt-2 flex gap-3 border-t border-stone-200 pt-2">
            @foreach ($omzet7Hari as $hari)
                <span class="flex-1 text-center text-xs {{ $loop->last ? 'font-semibold text-stone-900' : 'text-stone-500' }}">{{ $hari['tanggal']->translatedFormat('D d') }}</span>
            @endforeach
        </div>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">Status pesanan hari ini</h2>
        <ul class="mt-4 space-y-3">
            @foreach ($perStatus as $s)
                <li>
                    <div class="flex justify-between text-sm">
                        <span>{{ $s['label'] }}</span>
                        <span class="font-semibold">{{ $s['jumlah'] }}</span>
                    </div>
                    <div class="mt-1 h-2 rounded-full bg-stone-100">
                        <div class="h-2 rounded-full {{ $s['kode'] === 'dibatalkan' ? 'bg-red-400' : 'bg-orange-500' }}"
                             style="width: {{ round($s['jumlah'] / $maxStatus * 100) }}%"></div>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>
</div>

{{-- Pre-order + menu terlaris --}}
<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="rounded-xl bg-white p-5 shadow-sm xl:col-span-2">
        <div class="flex items-baseline justify-between">
            <h2 class="font-semibold text-stone-900">Pre-order 14 hari ke depan</h2>
            <span class="text-sm text-stone-500">{{ $preOrder->count() }} pesanan</span>
        </div>
        <div class="mt-4 overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="border-b border-stone-200 text-xs uppercase text-stone-500">
                    <tr>
                        <th class="py-2 pr-4 font-medium">Tanggal kirim</th>
                        <th class="py-2 pr-4 font-medium">Pelanggan</th>
                        <th class="py-2 pr-4 text-right font-medium">Item</th>
                        <th class="py-2 pr-4 text-right font-medium">Total</th>
                        <th class="py-2 font-medium">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($preOrder as $order)
                        <tr>
                            <td class="py-2 pr-4 whitespace-nowrap">{{ $order->delivery_date->translatedFormat('D, d M') }}</td>
                            <td class="py-2 pr-4">{{ $order->user->name }}</td>
                            <td class="py-2 pr-4 text-right">{{ $order->items_sum_qty }}</td>
                            <td class="py-2 pr-4 text-right whitespace-nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                            <td class="py-2"><span class="rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-6 text-center text-stone-500">Belum ada pre-order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-xl bg-white p-5 shadow-sm">
        <h2 class="font-semibold text-stone-900">5 menu terlaris bulan ini</h2>
        <ol class="mt-4 space-y-3">
            @forelse ($menuTerlaris as $menu)
                <li class="flex items-center gap-3">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full {{ $loop->first ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-600' }} text-xs font-bold">{{ $loop->iteration }}</span>
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-sm font-medium">{{ $menu->name }}</p>
                        <p class="text-xs text-stone-500">Rp {{ number_format($menu->omzet, 0, ',', '.') }}</p>
                    </div>
                    <span class="text-sm font-semibold">{{ $menu->porsi }} porsi</span>
                </li>
            @empty
                <li class="text-sm text-stone-500">Belum ada penjualan bulan ini.</li>
            @endforelse
        </ol>
    </div>
</div>

{{-- Pesanan belum lunas --}}
<div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
    <div class="flex items-baseline justify-between">
        <h2 class="font-semibold text-stone-900">Pesanan belum lunas</h2>
        <span class="text-sm text-stone-500">sampai hari ini</span>
    </div>
    <div class="mt-4 overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 text-xs uppercase text-stone-500">
                <tr>
                    <th class="py-2 pr-4 font-medium">Kode</th>
                    <th class="py-2 pr-4 font-medium">Tanggal kirim</th>
                    <th class="py-2 pr-4 font-medium">Pelanggan</th>
                    <th class="py-2 pr-4 font-medium">No. telepon</th>
                    <th class="py-2 pr-4 text-right font-medium">Total</th>
                    <th class="py-2 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($belumLunas as $order)
                    <tr>
                        <td class="py-2 pr-4 font-medium whitespace-nowrap"><a href="{{ route('kelola.pesanan.show', $order) }}" class="hover:text-orange-700">{{ $order->code }}</a></td>
                        <td class="py-2 pr-4 whitespace-nowrap">{{ $order->delivery_date->translatedFormat('d M Y') }}</td>
                        <td class="py-2 pr-4">{{ $order->user->name }}</td>
                        <td class="py-2 pr-4">{{ $order->user->phone }}</td>
                        <td class="py-2 pr-4 text-right whitespace-nowrap">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                        <td class="py-2"><span class="rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-6 text-center text-stone-500">Semua pesanan sudah lunas.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
