@extends('layouts.panel')

@section('title', 'Metode Pembayaran')

@section('content')
@include('owner.master._tabs')

<div class="mb-4 flex items-center justify-between">
    <p class="text-sm text-stone-500">Pilihan pembayaran yang muncul di halaman checkout pelanggan.</p>
    <a href="{{ route('owner.master.pembayaran.create') }}" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">+ Tambah metode</a>
</div>

<div class="grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-3">
    @foreach ($methods as $method)
        <div class="flex flex-col rounded-xl bg-white p-5 shadow-sm {{ $method->is_active ? '' : 'opacity-60' }}">
            <div class="flex items-start justify-between gap-2">
                <div>
                    <p class="text-xs text-stone-500">{{ \App\Models\PaymentMethod::JENIS[$method->type] }}</p>
                    <p class="font-semibold text-stone-900">{{ $method->name }}</p>
                </div>
                <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $method->is_active ? 'bg-green-100 text-green-800' : 'bg-stone-200 text-stone-600' }}">{{ $method->is_active ? 'Aktif' : 'Nonaktif' }}</span>
            </div>

            @if ($method->type === 'transfer')
                <p class="mt-3 text-lg font-bold tracking-wide">{{ $method->account_number }}</p>
            @elseif ($method->type === 'qris')
                @if ($method->qrisUrl())
                    <img src="{{ $method->qrisUrl() }}" alt="QRIS" class="mt-3 h-32 w-32 rounded-lg border border-stone-200 object-contain">
                @else
                    <p class="mt-3 rounded-lg bg-amber-50 p-2 text-sm text-amber-800">Gambar QRIS belum diupload. Pelanggan tidak bisa scan.</p>
                @endif
            @else
                <p class="mt-3 text-sm text-stone-500">Bayar di tempat atau ke kurir.</p>
            @endif

            <p class="mt-3 text-xs text-stone-500">Dipakai di {{ $method->orders_count }} pesanan</p>
            <div class="mt-auto flex gap-2 pt-4">
                <a href="{{ route('owner.master.pembayaran.edit', $method) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">Ubah</a>
                <form method="POST" action="{{ route('owner.master.pembayaran.destroy', $method) }}" onsubmit="return confirm(@js('Hapus metode ' . $method->name . '?'))">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
