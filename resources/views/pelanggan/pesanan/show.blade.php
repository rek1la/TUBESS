@extends('layouts.pelanggan')

@section('title', 'Pesanan ' . $order->code)

@section('content')
@php
    $tahapAkhir = $order->pickup_method === 'kurir_kedai' ? 'diantar' : 'siap_diambil';
    $tahap = [
        'menunggu' => 'Menunggu konfirmasi',
        'dikonfirmasi' => 'Dikonfirmasi',
        'diproses' => 'Diproses',
        $tahapAkhir => $tahapAkhir === 'diantar' ? 'Diantar' : 'Siap diambil',
        'selesai' => 'Selesai',
    ];
    $urutan = array_keys($tahap);
    $posisi = array_search($order->status, $urutan);
    $caraAmbil = ['pickup' => 'Ambil sendiri di kedai', 'kurir_kedai' => 'Diantar kurir kedai', 'kurir_sendiri' => 'Ojol pesanan sendiri'];
    $subtotal = $order->items->sum('subtotal');
    $perluBukti = $order->paymentMethod->type !== 'cash' && $order->payment_status !== 'lunas' && $order->status !== 'dibatalkan';
@endphp

<a href="{{ route('pelanggan.pesanan.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Pesanan saya</a>
<div class="mt-1 mb-6 flex flex-wrap items-end justify-between gap-2">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">{{ $order->type === 'preorder' ? 'Pre-order' : 'Pesanan harian' }}</h1>
        <p class="text-sm text-stone-500">{{ $order->code }} · untuk {{ $order->delivery_date->translatedFormat('l, d F Y') }}</p>
    </div>
    @if ($order->status === 'menunggu')
        <form method="POST" action="{{ route('pelanggan.pesanan.batal', $order) }}" onsubmit="return confirm('Batalkan pesanan ini?')">
            @csrf
            @method('PATCH')
            <button type="submit" class="rounded-lg border border-red-200 px-4 py-2 text-sm font-medium text-red-700 hover:bg-red-50">Batalkan pesanan</button>
        </form>
    @endif
</div>

{{-- Status --}}
<div class="mb-6 rounded-xl bg-white p-5 shadow-sm">
    @if ($order->status === 'dibatalkan')
        <p class="font-semibold text-red-700">Pesanan dibatalkan</p>
        @if ($order->cancel_reason) <p class="text-sm text-stone-500">{{ $order->cancel_reason }}</p> @endif
    @else
        <ol class="grid grid-cols-5 gap-2">
            @foreach ($tahap as $kode => $label)
                @php $lewat = $posisi !== false && $loop->index <= $posisi; @endphp
                <li>
                    <div class="h-1.5 rounded-full {{ $lewat ? 'bg-orange-500' : 'bg-stone-200' }}"></div>
                    <p class="mt-2 text-xs {{ $loop->index === $posisi ? 'font-semibold text-stone-900' : ($lewat ? 'text-stone-600' : 'text-stone-400') }}">{{ $label }}</p>
                </li>
            @endforeach
        </ol>
    @endif
</div>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Item --}}
    <div class="rounded-xl bg-white p-5 shadow-sm lg:col-span-2">
        <h2 class="font-semibold text-stone-900">Isi pesanan</h2>
        <ul class="mt-3 divide-y divide-stone-100">
            @foreach ($order->items as $item)
                <li class="flex justify-between gap-3 py-2 text-sm">
                    <div>
                        <p><span class="font-medium">{{ $item->qty }}×</span> {{ $item->menu->name }}</p>
                        <p class="text-xs text-stone-500">
                            {{ collect([$item->spice_request, $item->sambal_separate ? 'sambal dipisah' : null, $item->note])->filter()->implode(' · ') }}
                        </p>
                    </div>
                    <span class="shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                </li>
            @endforeach
        </ul>
        <div class="mt-3 space-y-1 border-t border-stone-100 pt-3 text-sm">
            <div class="flex justify-between"><span class="text-stone-600">Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
            <div class="flex justify-between">
                <span class="text-stone-600">Ongkir</span>
                <span>
                    @if ($order->shipping_fee === null) <span class="text-amber-700">menunggu dicek kedai</span>
                    @elseif ($order->shipping_fee === 0 && $order->pickup_method === 'kurir_kedai') Gratis
                    @else Rp {{ number_format($order->shipping_fee, 0, ',', '.') }}
                    @endif
                </span>
            </div>
            <div class="flex justify-between pt-1 text-base font-bold">
                <span>Total</span>
                <span class="text-orange-700">Rp {{ number_format($order->total, 0, ',', '.') }}{{ $order->shipping_fee === null ? ' + ongkir' : '' }}</span>
            </div>
        </div>
    </div>

    {{-- Pengambilan & pembayaran --}}
    <div class="space-y-6">
        <div class="rounded-xl bg-white p-5 shadow-sm text-sm">
            <h2 class="font-semibold text-stone-900">Pengambilan</h2>
            <p class="mt-2">{{ $caraAmbil[$order->pickup_method] }}</p>
            @if ($order->address)
                <p class="mt-1 text-stone-600">{{ $order->address }}</p>
                <p class="text-xs text-stone-500">± {{ number_format($order->distance_km, 1, ',', '.') }} km dari kedai</p>
            @endif
        </div>

        <div class="rounded-xl bg-white p-5 shadow-sm text-sm">
            <h2 class="font-semibold text-stone-900">Pembayaran</h2>
            <p class="mt-2">{{ $order->paymentMethod->name }}
                @if ($order->paymentMethod->account_number) · {{ $order->paymentMethod->account_number }} @endif
            </p>
            <p class="mt-1 font-semibold {{ $order->payment_status === 'lunas' ? 'text-green-700' : 'text-amber-700' }}">
                {{ $order->payment_status === 'lunas' ? 'Lunas' : 'Belum lunas' }}
            </p>

            @if ($order->payment_proof)
                <a href="{{ asset('storage/' . $order->payment_proof) }}" target="_blank" class="mt-2 inline-block text-orange-700 hover:underline">Lihat bukti bayar</a>
            @endif

            @if ($perluBukti)
                @if ($order->shipping_fee === null)
                    <p class="mt-3 rounded-lg bg-amber-50 p-3 text-amber-900">Tunggu kedai mengecek ongkir. Setelah totalnya pasti, bayar lalu upload buktinya di sini.</p>
                @else
                    <form method="POST" action="{{ route('pelanggan.pesanan.bukti', $order) }}" enctype="multipart/form-data" class="mt-3">
                        @csrf
                        <label for="payment_proof" class="block text-xs font-medium text-stone-700">{{ $order->payment_proof ? 'Ganti bukti bayar' : 'Upload bukti bayar' }}</label>
                        <input id="payment_proof" name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp"
                               class="mt-1 block w-full text-xs text-stone-600 file:mr-2 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-1.5">
                        @error('payment_proof') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                        <button type="submit" class="mt-2 rounded-lg bg-stone-900 px-3 py-1.5 text-xs font-semibold text-white hover:bg-stone-700">Kirim</button>
                    </form>
                @endif
            @endif
        </div>
    </div>
</div>
@endsection
