@extends('layouts.panel')

@section('title', 'Pesanan ' . $order->code)

@section('content')
@php
    $warnaStatus = \App\Models\Order::WARNA_STATUS;
    $caraAmbil = \App\Models\Order::CARA_AMBIL;
@endphp
@php
    $subtotal = $order->items->sum('subtotal');
    $berikutnya = $order->statusBerikutnya();
    $labelTombol = [
        'dikonfirmasi' => 'Konfirmasi pesanan',
        'diproses' => 'Mulai diproses',
        'siap_diambil' => 'Tandai siap diambil',
        'diantar' => 'Tandai sedang diantar',
        'selesai' => 'Tandai selesai',
    ];
    $kelasInput = 'block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200';
@endphp

<a href="{{ route('kelola.pesanan.index', ['tanggal' => $order->delivery_date->toDateString()]) }}" class="text-sm text-stone-500 hover:text-stone-800">← Daftar pesanan</a>
<div class="mt-1 mb-6 flex flex-wrap items-center gap-3">
    <h1 class="text-2xl font-bold text-stone-900">{{ $order->code }}</h1>
    <span class="rounded-full px-2.5 py-0.5 text-sm font-medium {{ $warnaStatus[$order->status] }}">{{ $order->statusLabel() }}</span>
    <span class="text-sm text-stone-500">{{ $order->type === 'preorder' ? 'Pre-order' : 'Pesanan harian' }} · kirim {{ $order->delivery_date->translatedFormat('l, d F Y') }}</span>
</div>

<div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
    <div class="space-y-6 xl:col-span-2">

        {{-- Langkah berikutnya --}}
        @unless ($order->sudahBerakhir())
            <section class="rounded-xl border-2 border-orange-200 bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-stone-900">Langkah berikutnya</h2>

                @if ($order->ongkirBelumDicek())
                    <div class="mt-3 rounded-lg bg-amber-50 p-4">
                        <p class="text-sm font-semibold text-amber-900">Isi ongkir dulu ({{ number_format($order->distance_km, 1, ',', '.') }} km dari kedai)</p>
                        <p class="mt-1 text-sm text-amber-800">Cek tarif di aplikasi ojol dari kedai ke titik pelanggan, lalu isi di sini.</p>
                        <a href="https://www.google.com/maps/dir/?api=1&destination={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener"
                           class="mt-2 inline-block text-sm font-semibold text-orange-700 hover:underline">Lihat rute di Google Maps</a>
                    </div>
                @endif

                <div class="mt-4 flex flex-wrap gap-2">
                    @foreach ($berikutnya as $status)
                        @continue($status === 'dibatalkan')
                        <form method="POST" action="{{ route('kelola.pesanan.status', $order) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status }}">
                            <button type="submit" @disabled($status === 'dikonfirmasi' && $order->ongkirBelumDicek())
                                    class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700 disabled:cursor-not-allowed disabled:bg-stone-300">
                                {{ $labelTombol[$status] }}
                            </button>
                        </form>
                    @endforeach
                </div>

                @if (in_array('dibatalkan', $berikutnya))
                    <details class="mt-4 text-sm" @if ($errors->has('cancel_reason')) open @endif>
                        <summary class="cursor-pointer text-red-700">Batalkan pesanan</summary>
                        <form method="POST" action="{{ route('kelola.pesanan.status', $order) }}" class="mt-3 flex flex-wrap gap-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="dibatalkan">
                            <input type="text" name="cancel_reason" value="{{ old('cancel_reason') }}" placeholder="Alasan, mis. menu habis" maxlength="200" class="{{ $kelasInput }} min-w-0 flex-1">
                            <button type="submit" class="rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 hover:bg-red-50">Batalkan</button>
                        </form>
                        @error('cancel_reason') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </details>
                @endif
                @error('status') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </section>
        @endunless

        @if ($order->status === 'dibatalkan' && $order->cancel_reason)
            <div class="rounded-xl bg-red-50 p-4 text-sm text-red-800">Dibatalkan: {{ $order->cancel_reason }}</div>
        @endif

        {{-- Isi pesanan --}}
        <section class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-stone-900">Isi pesanan</h2>
            <ul class="mt-3 divide-y divide-stone-100">
                @foreach ($order->items as $item)
                    <li class="flex justify-between gap-3 py-2.5 text-sm">
                        <div>
                            <p><span class="text-base font-bold">{{ $item->qty }}×</span> {{ $item->menu->name }}</p>
                            <div class="mt-1 flex flex-wrap gap-1.5 text-xs">
                                @if ($item->spice_request) <span class="rounded-full bg-orange-100 px-2 py-0.5 font-medium text-orange-800">{{ $item->spice_request }}</span> @endif
                                @if ($item->sambal_separate) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-stone-700">sambal dipisah</span> @endif
                                @if ($item->note) <span class="rounded-full bg-stone-100 px-2 py-0.5 text-stone-700">{{ $item->note }}</span> @endif
                            </div>
                        </div>
                        <span class="shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-3 space-y-1 border-t border-stone-100 pt-3 text-sm">
                <div class="flex justify-between"><span class="text-stone-600">Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span class="text-stone-600">Ongkir</span>
                    <span>{{ $order->shipping_fee === null ? 'belum diisi' : 'Rp ' . number_format($order->shipping_fee, 0, ',', '.') }}</span></div>
                <div class="flex justify-between pt-1 text-base font-bold"><span>Total</span><span>Rp {{ number_format($order->total, 0, ',', '.') }}</span></div>
            </div>
        </section>
    </div>

    <div class="space-y-6">
        {{-- Pelanggan & pengambilan --}}
        <section class="rounded-xl bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-stone-900">Pelanggan</h2>
            <p class="mt-2 font-medium">{{ $order->user->name }}</p>
            <a href="https://wa.me/62{{ ltrim($order->user->phone, '0') }}" target="_blank" rel="noopener" class="text-green-700 hover:underline">{{ $order->user->phone }} · WhatsApp</a>

            <h2 class="mt-5 font-semibold text-stone-900">Pengambilan</h2>
            <p class="mt-2">{{ $caraAmbil[$order->pickup_method] }}</p>
            @if ($order->pickup_method === 'kurir_kedai')
                <p class="mt-1 text-stone-600">{{ $order->address }}</p>
                <p class="text-xs text-stone-500">{{ number_format($order->distance_km, 1, ',', '.') }} km dari kedai</p>
                @if ($order->latitude)
                    <a href="https://www.google.com/maps/search/?api=1&query={{ $order->latitude }},{{ $order->longitude }}" target="_blank" rel="noopener"
                       class="mt-1 inline-block font-semibold text-orange-700 hover:underline">Buka lokasi di Maps</a>
                @endif

                @unless ($order->sudahBerakhir())
                    <form method="POST" action="{{ route('kelola.pesanan.ongkir', $order) }}" class="mt-4">
                        @csrf
                        @method('PATCH')
                        <label for="shipping_fee" class="block text-xs font-medium text-stone-700">Ongkir (Rp)</label>
                        <div class="mt-1 flex gap-2">
                            <input id="shipping_fee" name="shipping_fee" type="number" min="0" step="500" value="{{ old('shipping_fee', $order->shipping_fee) }}" placeholder="15000" class="{{ $kelasInput }} min-w-0 flex-1">
                            <button type="submit" class="rounded-lg bg-stone-900 px-3 py-2 text-sm font-semibold text-white hover:bg-stone-700">Simpan</button>
                        </div>
                        @error('shipping_fee') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                    </form>
                @endunless
            @endif
        </section>

        {{-- Pembayaran --}}
        <section class="rounded-xl bg-white p-5 text-sm shadow-sm">
            <h2 class="font-semibold text-stone-900">Pembayaran</h2>
            <p class="mt-2">{{ $order->paymentMethod->name }}</p>
            <p class="mt-1 font-semibold {{ $order->payment_status === 'lunas' ? 'text-green-700' : 'text-amber-700' }}">{{ $order->payment_status === 'lunas' ? 'Lunas' : 'Belum lunas' }}</p>

            @if ($order->payment_proof)
                <a href="{{ asset('storage/' . $order->payment_proof) }}" target="_blank" class="mt-3 block">
                    <img src="{{ asset('storage/' . $order->payment_proof) }}" alt="Bukti bayar" class="max-h-64 w-full rounded-lg border border-stone-200 object-contain">
                </a>
                <p class="mt-1 text-xs text-stone-500">Klik gambar untuk memperbesar. Cocokkan nominalnya dengan total.</p>
            @elseif ($order->paymentMethod->type !== 'cash')
                <p class="mt-2 text-xs text-stone-500">Pelanggan belum upload bukti bayar.</p>
            @endif

            @if ($order->status !== 'dibatalkan')
                <form method="POST" action="{{ route('kelola.pesanan.pembayaran', $order) }}" class="mt-4">
                    @csrf
                    @method('PATCH')
                    @if ($order->payment_status === 'lunas')
                        <input type="hidden" name="payment_status" value="belum_bayar">
                        <button type="submit" class="text-xs text-stone-500 hover:text-red-700 hover:underline">Batalkan tanda lunas</button>
                    @else
                        <input type="hidden" name="payment_status" value="lunas">
                        <button type="submit" @disabled($order->ongkirBelumDicek())
                                class="w-full rounded-lg bg-green-600 px-4 py-2 text-sm font-semibold text-white hover:bg-green-700 disabled:cursor-not-allowed disabled:bg-stone-300">
                            Tandai lunas
                        </button>
                    @endif
                </form>
            @endif
        </section>
    </div>
</div>
@endsection
