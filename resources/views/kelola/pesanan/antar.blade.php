@extends('layouts.panel')

@section('title', 'Antar Hari Ini')

@section('content')
@php
    $warnaStatus = \App\Models\Order::WARNA_STATUS;
    $caraAmbil = \App\Models\Order::CARA_AMBIL;
@endphp

<div class="mb-6">
    <h1 class="text-2xl font-bold text-stone-900">Antar hari ini</h1>
    <p class="text-sm text-stone-500">{{ now()->translatedFormat('l, d F Y') }} · urut dari yang terdekat · {{ $orders->count() }} alamat</p>
</div>

<div class="space-y-4">
    @forelse ($orders as $order)
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div class="flex gap-3">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-stone-900 font-bold text-white">{{ $loop->iteration }}</span>
                    <div>
                        <p class="font-semibold text-stone-900">{{ $order->user->name }} <span class="font-normal text-stone-500">· {{ number_format($order->distance_km, 1, ',', '.') }} km</span></p>
                        <p class="text-sm text-stone-600">{{ $order->address }}</p>
                        <p class="text-xs text-stone-500">{{ $order->code }} · {{ $order->user->phone }}</p>
                    </div>
                </div>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
            </div>

            <p class="mt-3 text-sm">
                @foreach ($order->items as $item)
                    {{ $item->qty }}× {{ $item->menu->name }}{{ $item->spice_request ? ' (' . $item->spice_request . ')' : '' }}{{ $loop->last ? '' : ',' }}
                @endforeach
            </p>
            <p class="mt-1 text-sm">
                <span class="font-semibold">Rp {{ number_format($order->total, 0, ',', '.') }}</span>
                · {{ $order->paymentMethod->name }} ·
                @if ($order->payment_status === 'lunas')
                    <span class="font-semibold text-green-700">sudah lunas</span>
                @else
                    <span class="font-semibold text-amber-700">{{ $order->paymentMethod->type === 'cash' ? 'tagih cash ke pelanggan' : 'belum lunas' }}</span>
                @endif
            </p>

            <div class="mt-4 flex flex-wrap gap-2">
                @if ($order->latitude)
                    <a href="https://www.google.com/maps/dir/?api=1&destination={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener"
                       class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Rute di Maps</a>
                @endif
                <a href="https://wa.me/62{{ ltrim($order->user->phone, '0') }}" target="_blank" rel="noopener"
                   class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">WhatsApp</a>
                <a href="{{ route('kelola.pesanan.show', $order) }}" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Detail</a>

                @foreach ($order->statusBerikutnya() as $status)
                    @continue($status === 'dibatalkan')
                    <form method="POST" action="{{ route('kelola.pesanan.status', $order) }}">
                        @csrf
                        @method('PATCH')
                        <input type="hidden" name="status" value="{{ $status }}">
                        <button type="submit" @disabled($status === 'dikonfirmasi' && $order->ongkirBelumDicek())
                                class="rounded-lg bg-orange-600 px-3 py-2 text-sm font-semibold text-white hover:bg-orange-700 disabled:bg-stone-300">
                            {{ ['dikonfirmasi' => 'Konfirmasi', 'diproses' => 'Mulai diproses', 'diantar' => 'Berangkat antar', 'selesai' => 'Sudah sampai'][$status] ?? $status }}
                        </button>
                    </form>
                @endforeach
            </div>
        </div>
    @empty
        <div class="rounded-xl bg-white p-10 text-center text-stone-500 shadow-sm">Tidak ada pesanan yang perlu diantar hari ini.</div>
    @endforelse
</div>
@endsection
