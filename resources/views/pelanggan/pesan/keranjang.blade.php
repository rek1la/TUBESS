@extends('layouts.pelanggan')

@section('title', $jenis === 'preorder' ? 'Keranjang Pre-order' : 'Keranjang')

@section('content')
@php
    $po = $jenis === 'preorder';
    $minimal = \App\Services\KeranjangPreOrder::MINIMAL_MENU;
    $kurang = $po ? max(0, $minimal - $items->sum('qty')) : 0;
    $rute = $po
        ? ['menu' => 'pelanggan.preorder.index', 'update' => 'pelanggan.preorder.keranjang.update', 'destroy' => 'pelanggan.preorder.keranjang.destroy', 'checkout' => 'pelanggan.preorder.checkout.create']
        : ['menu' => 'pelanggan.pesan.index', 'update' => 'pelanggan.keranjang.update', 'destroy' => 'pelanggan.keranjang.destroy', 'checkout' => 'pelanggan.checkout.create'];
@endphp
<h1 class="mb-6 text-2xl font-bold text-stone-900">{{ $po ? 'Keranjang pre-order' : 'Keranjang' }}</h1>

@error('qty') <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div> @enderror

@if ($items->isEmpty())
    <div class="rounded-xl bg-white p-10 text-center shadow-sm">
        <p class="font-semibold text-stone-900">Keranjangmu masih kosong.</p>
        <a href="{{ route($rute['menu']) }}" class="mt-4 inline-block rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">{{ $po ? 'Lihat menu pre-order' : 'Lihat menu hari ini' }}</a>
    </div>
@else
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="divide-y divide-stone-100 rounded-xl bg-white shadow-sm lg:col-span-2">
            @foreach ($items as $item)
                <div class="flex flex-wrap items-center gap-4 p-4">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold text-stone-900">{{ $item->menu->name }}</p>
                        <p class="text-sm text-stone-500">Rp {{ number_format($item->menu->price, 0, ',', '.') }} / porsi</p>
                        <div class="mt-1 flex flex-wrap gap-1.5 text-xs">
                            @if ($item->spice_request) <span class="rounded-full bg-orange-50 px-2 py-0.5 text-orange-800">{{ $item->spice_request }}</span> @endif
                            @if ($item->sambal_separate) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-stone-700">sambal dipisah</span> @endif
                            @if ($item->note) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-stone-700">{{ $item->note }}</span> @endif
                        </div>
                    </div>

                    <form method="POST" action="{{ route($rute['update'], $item->kunci) }}" class="flex items-center gap-2">
                        @csrf
                        @method('PATCH')
                        <input type="number" name="qty" value="{{ $item->qty }}" min="1" max="999" aria-label="Jumlah porsi" onchange="this.form.submit()"
                               class="w-20 rounded-lg border border-stone-300 px-3 py-1.5 text-sm outline-none focus:border-orange-500">
                    </form>

                    <p class="w-28 text-right font-semibold">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</p>

                    <form method="POST" action="{{ route($rute['destroy'], $item->kunci) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="text-sm text-red-600 hover:underline">Hapus</button>
                    </form>
                </div>
            @endforeach
        </div>

        <div class="h-fit rounded-xl bg-white p-5 shadow-sm">
            <div class="flex justify-between text-sm">
                <span class="text-stone-600">Subtotal ({{ $items->sum('qty') }} porsi)</span>
                <span class="font-semibold">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            <p class="mt-1 text-xs text-stone-500">Ongkir dihitung di langkah berikutnya.</p>
            @if ($kurang > 0)
                <p class="mt-4 rounded-lg bg-amber-50 p-3 text-sm text-amber-900">Pre-order minimal {{ $minimal }} menu. Tambah {{ $kurang }} porsi lagi.</p>
                <span class="mt-3 block cursor-not-allowed rounded-lg bg-stone-300 px-4 py-2.5 text-center text-sm font-semibold text-white">Lanjut ke checkout</span>
            @else
                <a href="{{ route($rute['checkout']) }}" class="mt-4 block rounded-lg bg-orange-600 px-4 py-2.5 text-center text-sm font-semibold text-white hover:bg-orange-700">Lanjut ke checkout</a>
            @endif
            <a href="{{ route($rute['menu']) }}" class="mt-2 block text-center text-sm text-stone-600 hover:text-stone-900">+ Tambah menu lain</a>
        </div>
    </div>
@endif
@endsection
