@extends('layouts.panel')

@section('title', 'Pesanan')

@section('content')
@php
    $warnaStatus = \App\Models\Order::WARNA_STATUS;
    $caraAmbil = \App\Models\Order::CARA_AMBIL;
@endphp
@php
    $kelasPilih = 'rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500';
@endphp

<div class="mb-6">
    <h1 class="text-2xl font-bold text-stone-900">Pesanan</h1>
    <p class="text-sm text-stone-500">Urutan: yang perlu dikonfirmasi paling atas.</p>
</div>

{{-- Filter --}}
<form method="GET" action="{{ route('kelola.pesanan.index') }}" class="mb-4 grid grid-cols-2 gap-3 rounded-xl bg-white p-4 shadow-sm md:grid-cols-4 xl:grid-cols-8">
    <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Kode, nama, no. telp"
           class="{{ $kelasPilih }} col-span-2 focus:ring-2 focus:ring-orange-200">
    <div class="col-span-2 flex gap-2 md:col-span-2 xl:col-span-1">
        <input type="date" name="tanggal" value="{{ $tanggal !== 'semua' ? $tanggal : '' }}" class="{{ $kelasPilih }} min-w-0 flex-1">
    </div>
    <select name="status" class="{{ $kelasPilih }}">
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Belum selesai</option>
        @foreach (\App\Models\Order::STATUS as $kode => $label)
            <option value="{{ $kode }}" @selected(request('status') === $kode)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="tipe" class="{{ $kelasPilih }}">
        <option value="">Harian & pre-order</option>
        <option value="harian" @selected(request('tipe') === 'harian')>Harian</option>
        <option value="preorder" @selected(request('tipe') === 'preorder')>Pre-order</option>
    </select>
    <select name="ambil" class="{{ $kelasPilih }}">
        <option value="">Semua cara ambil</option>
        @foreach ($caraAmbil as $kode => $label)
            <option value="{{ $kode }}" @selected(request('ambil') === $kode)>{{ $label }}</option>
        @endforeach
    </select>
    <select name="bayar" class="{{ $kelasPilih }}">
        <option value="">Semua pembayaran</option>
        <option value="belum_bayar" @selected(request('bayar') === 'belum_bayar')>Belum lunas</option>
        <option value="lunas" @selected(request('bayar') === 'lunas')>Lunas</option>
    </select>
    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Terapkan</button>
</form>

<div class="mb-4 flex flex-wrap items-center gap-2 text-sm">
    <span class="text-stone-500">Tanggal:</span>
    <a href="{{ route('kelola.pesanan.index', ['tanggal' => now()->toDateString()]) }}" class="rounded-full px-3 py-1 {{ $tanggal === now()->toDateString() ? 'bg-orange-600 text-white' : 'bg-white text-stone-700 hover:bg-stone-200' }}">Hari ini</a>
    <a href="{{ route('kelola.pesanan.index', ['tanggal' => now()->addDay()->toDateString()]) }}" class="rounded-full px-3 py-1 {{ $tanggal === now()->addDay()->toDateString() ? 'bg-orange-600 text-white' : 'bg-white text-stone-700 hover:bg-stone-200' }}">Besok</a>
    <a href="{{ route('kelola.pesanan.index', ['tanggal' => 'semua', 'status' => 'aktif']) }}" class="rounded-full px-3 py-1 {{ $tanggal === 'semua' ? 'bg-orange-600 text-white' : 'bg-white text-stone-700 hover:bg-stone-200' }}">Semua tanggal</a>
    <span class="ml-auto text-stone-500">{{ $orders->total() }} pesanan</span>
</div>

<div class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Pesanan</th>
                    <th class="px-4 py-3 font-medium">Pelanggan</th>
                    <th class="px-4 py-3 font-medium">Kirim</th>
                    <th class="px-4 py-3 font-medium">Cara ambil</th>
                    <th class="px-4 py-3 text-right font-medium">Total</th>
                    <th class="px-4 py-3 font-medium">Bayar</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($orders as $order)
                    <tr class="cursor-pointer hover:bg-orange-50/40" onclick="window.location='{{ route('kelola.pesanan.show', $order) }}'">
                        <td class="px-4 py-3">
                            <a href="{{ route('kelola.pesanan.show', $order) }}" class="font-semibold text-stone-900 hover:text-orange-700">{{ $order->code }}</a>
                            <p class="text-xs text-stone-500">{{ $order->type === 'preorder' ? 'Pre-order' : 'Harian' }} · {{ $order->items_sum_qty }} porsi</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $order->user->name }}</p>
                            <p class="text-xs text-stone-500">{{ $order->user->phone }}</p>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $order->delivery_date->translatedFormat('D, d M') }}</td>
                        <td class="px-4 py-3">
                            {{ $caraAmbil[$order->pickup_method] }}
                            @if ($order->distance_km !== null)
                                <p class="text-xs text-stone-500">{{ number_format($order->distance_km, 1, ',', '.') }} km</p>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">
                            Rp {{ number_format($order->total, 0, ',', '.') }}
                            @if ($order->ongkirBelumDicek())
                                <p class="text-xs font-semibold text-amber-700">ongkir belum diisi</p>
                            @endif
                        </td>
                        <td class="px-4 py-3">
                            <span class="text-xs font-medium {{ $order->payment_status === 'lunas' ? 'text-green-700' : 'text-amber-700' }}">{{ $order->payment_status === 'lunas' ? 'Lunas' : 'Belum' }}</span>
                            <p class="text-xs text-stone-500">{{ $order->paymentMethod->name }}{{ $order->payment_proof && $order->payment_status !== 'lunas' ? ' · ada bukti' : '' }}</p>
                        </td>
                        <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium whitespace-nowrap {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone-500">Tidak ada pesanan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">{{ $orders->links() }}</div>
@endsection
