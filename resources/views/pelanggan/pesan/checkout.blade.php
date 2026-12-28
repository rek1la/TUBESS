@extends('layouts.pelanggan')

@section('title', 'Checkout')

@section('content')
@php
    $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200';
    $caraAmbil = [
        'pickup'        => ['Ambil sendiri', 'Datang dan ambil di kedai.'],
        'kurir_kedai'   => ['Diantar kurir kedai', "Gratis sampai {$batasGratisKm} km. Lebih jauh, ongkir mengikuti tarif ojol dan dicek dulu oleh kedai."],
        'kurir_sendiri' => ['Ojol pesanan sendiri', 'Kamu pesan Gojek/Grab sendiri untuk mengambil di kedai.'],
    ];
    $pilihanAmbil = old('pickup_method', 'pickup');
    $po = $jenis === 'preorder';
    $pilihanBayar = old('payment_method_id', $paymentMethods->first()?->id);
@endphp

<a href="{{ route($po ? 'pelanggan.preorder.keranjang' : 'pelanggan.keranjang.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Kembali ke keranjang</a>
<h1 class="mt-1 mb-6 text-2xl font-bold text-stone-900">{{ $po ? 'Checkout pre-order' : 'Checkout' }}</h1>

<form method="POST" action="{{ route($po ? 'pelanggan.preorder.checkout.store' : 'pelanggan.checkout.store') }}" enctype="multipart/form-data" id="form-checkout"
      data-kedai-lat="{{ $lokasiKedai[0] }}" data-kedai-lng="{{ $lokasiKedai[1] }}" data-batas-km="{{ $batasGratisKm }}">
    @csrf
    <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">

            {{-- Tanggal kirim (khusus pre-order) --}}
            @if ($po)
                <section class="rounded-xl bg-white p-5 shadow-sm">
                    <h2 class="font-semibold text-stone-900">Tanggal kirim</h2>
                    <p class="mt-1 text-sm text-stone-500">Antara {{ $tanggalPalingCepat->translatedFormat('d M') }} dan {{ $tanggalPalingLambat->translatedFormat('d M Y') }} (H+3 sampai H+14).</p>
                    <input type="date" name="delivery_date" value="{{ old('delivery_date', $tanggalPalingCepat->toDateString()) }}"
                           min="{{ $tanggalPalingCepat->toDateString() }}" max="{{ $tanggalPalingLambat->toDateString() }}"
                           class="{{ $kelasInput }} max-w-56">
                    @error('delivery_date') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </section>
            @endif

            {{-- 1. Cara ambil --}}
            <section class="rounded-xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-stone-900">{{ $po ? '' : '1. ' }}Cara ambil pesanan</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($caraAmbil as $nilai => [$judul, $ket])
                        <label class="cursor-pointer rounded-xl border-2 border-stone-200 p-3 has-checked:border-orange-500 has-checked:bg-orange-50">
                            <input type="radio" name="pickup_method" value="{{ $nilai }}" @checked($pilihanAmbil === $nilai) class="sr-only">
                            <p class="text-sm font-semibold text-stone-900">{{ $judul }}</p>
                            <p class="mt-1 text-xs text-stone-500">{{ $ket }}</p>
                        </label>
                    @endforeach
                </div>
                @error('pickup_method') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                {{-- Alamat & titik lokasi, hanya untuk diantar kurir kedai --}}
                <div id="bagian-alamat" class="mt-5 space-y-4 border-t border-stone-100 pt-5 {{ $pilihanAmbil === 'kurir_kedai' ? '' : 'hidden' }}">
                    <div>
                        <label for="address" class="block text-sm font-medium text-stone-700">Alamat lengkap</label>
                        <textarea id="address" name="address" rows="2" placeholder="Nama jalan, nomor rumah, patokan" class="{{ $kelasInput }}">{{ old('address') }}</textarea>
                        @error('address') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <p class="text-sm font-medium text-stone-700">Titik lokasi</p>
                        <button type="button" id="tombol-lokasi" class="mt-1 rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                            Pakai lokasi saya sekarang
                        </button>
                        <p id="pesan-lokasi" class="mt-1 text-xs text-stone-500">Atau salin koordinat dari Google Maps: klik kanan di peta, lalu klik angka koordinatnya.</p>
                        <div class="mt-2 grid grid-cols-2 gap-3">
                            <input type="text" name="latitude" id="latitude" value="{{ old('latitude') }}" placeholder="Latitude, mis. -6.2297" inputmode="decimal" class="{{ $kelasInput }}">
                            <input type="text" name="longitude" id="longitude" value="{{ old('longitude') }}" placeholder="Longitude, mis. 106.8295" inputmode="decimal" class="{{ $kelasInput }}">
                        </div>
                        @error('latitude') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <p id="info-jarak" class="mt-2 hidden rounded-lg px-3 py-2 text-sm"></p>
                    </div>
                </div>
            </section>

            {{-- 2. Pembayaran --}}
            <section class="rounded-xl bg-white p-5 shadow-sm">
                <h2 class="font-semibold text-stone-900">{{ $po ? '' : '2. ' }}Pembayaran</h2>
                <div class="mt-3 grid gap-3 sm:grid-cols-3">
                    @foreach ($paymentMethods as $metode)
                        <label class="cursor-pointer rounded-xl border-2 border-stone-200 p-3 has-checked:border-orange-500 has-checked:bg-orange-50">
                            <input type="radio" name="payment_method_id" value="{{ $metode->id }}" data-tipe="{{ $metode->type }}" @checked($pilihanBayar == $metode->id) class="sr-only">
                            <p class="text-sm font-semibold text-stone-900">{{ $metode->name }}</p>
                            <p class="mt-1 text-xs text-stone-500">
                                @if ($metode->type === 'cash') Bayar saat ambil / ke kurir
                                @elseif ($metode->type === 'transfer') Transfer lalu upload bukti
                                @else Scan QR lalu upload bukti
                                @endif
                            </p>
                        </label>
                    @endforeach
                </div>
                @error('payment_method_id') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror

                {{-- Detail rekening / QRIS --}}
                @foreach ($paymentMethods->where('type', '!=', 'cash') as $metode)
                    <div data-detail-bayar="{{ $metode->id }}" class="mt-4 hidden rounded-lg bg-stone-50 p-4 text-sm">
                        @if ($metode->type === 'transfer')
                            <p class="text-stone-600">Transfer ke <span class="font-semibold text-stone-900">{{ $metode->name }}</span></p>
                            <p class="mt-1 text-lg font-bold tracking-wide text-stone-900">{{ $metode->account_number ?? '-' }}</p>
                        @else
                            <p class="text-stone-600">Scan kode QRIS kedai:</p>
                            @if ($metode->qris_image)
                                <img src="{{ asset('storage/' . $metode->qris_image) }}" alt="QRIS kedai" class="mt-2 w-48 rounded-lg border border-stone-200">
                            @else
                                <p class="mt-1 text-stone-500">Gambar QRIS belum diupload kedai. Minta QR lewat WhatsApp.</p>
                            @endif
                        @endif
                    </div>
                @endforeach

                <div id="bagian-bukti" class="mt-4 hidden">
                    <label for="payment_proof" class="block text-sm font-medium text-stone-700">Bukti bayar</label>
                    <input id="payment_proof" name="payment_proof" type="file" accept="image/jpeg,image/png,image/webp"
                           class="mt-1 block w-full text-sm text-stone-600 file:mr-3 file:rounded-lg file:border-0 file:bg-stone-100 file:px-3 file:py-2 file:text-sm file:font-medium hover:file:bg-stone-200">
                    <p id="ket-bukti" class="mt-1 text-xs text-stone-500">JPG, PNG, atau WEBP. Maksimal 2 MB.</p>
                    @error('payment_proof') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
            </section>
        </div>

        {{-- Ringkasan --}}
        <aside class="h-fit rounded-xl bg-white p-5 shadow-sm lg:sticky lg:top-20">
            <h2 class="font-semibold text-stone-900">Ringkasan pesanan</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($items as $item)
                    <li class="flex justify-between gap-3">
                        <span>{{ $item->qty }}× {{ $item->menu->name }}
                            @if ($item->spice_request) <span class="text-xs text-orange-700">({{ $item->spice_request }})</span> @endif
                        </span>
                        <span class="shrink-0">Rp {{ number_format($item->subtotal, 0, ',', '.') }}</span>
                    </li>
                @endforeach
            </ul>
            <div class="mt-4 space-y-1 border-t border-stone-100 pt-3 text-sm">
                <div class="flex justify-between"><span class="text-stone-600">Subtotal</span><span>Rp {{ number_format($subtotal, 0, ',', '.') }}</span></div>
                <div class="flex justify-between"><span class="text-stone-600">Ongkir</span><span id="ringkasan-ongkir">Rp 0</span></div>
            </div>
            <div class="mt-3 flex justify-between border-t border-stone-100 pt-3">
                <span class="font-semibold">Total</span>
                <span class="text-lg font-bold text-orange-700" id="ringkasan-total" data-subtotal="{{ $subtotal }}">Rp {{ number_format($subtotal, 0, ',', '.') }}</span>
            </div>
            <button type="submit" class="mt-5 w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">{{ $po ? 'Buat pre-order' : 'Buat pesanan' }}</button>
            <p class="mt-2 text-center text-xs text-stone-500">Pesanan bisa dibatalkan selama belum dikonfirmasi kedai.</p>
        </aside>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('form-checkout');
    var batasKm = parseFloat(form.dataset.batasKm);
    var kedai = [parseFloat(form.dataset.kedaiLat), parseFloat(form.dataset.kedaiLng)];
    var subtotal = parseInt(document.getElementById('ringkasan-total').dataset.subtotal, 10);
    var rupiah = function (n) { return 'Rp ' + n.toLocaleString('id-ID'); };

    function pilihan(nama) {
        var el = form.querySelector('input[name="' + nama + '"]:checked');
        return el;
    }

    // Jarak garis lurus (sama dengan rumus di server)
    function jarakKm(lat, lng) {
        var r = 6371, rad = Math.PI / 180;
        var dLat = (lat - kedai[0]) * rad, dLng = (lng - kedai[1]) * rad;
        var a = Math.sin(dLat / 2) ** 2 + Math.cos(kedai[0] * rad) * Math.cos(lat * rad) * Math.sin(dLng / 2) ** 2;
        return r * 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
    }

    // Ongkir: 0 = gratis, null = menunggu dicek kedai
    function hitungOngkir() {
        var ambil = pilihan('pickup_method');
        if (!ambil || ambil.value !== 'kurir_kedai') return 0;
        var lat = parseFloat(document.getElementById('latitude').value);
        var lng = parseFloat(document.getElementById('longitude').value);
        if (isNaN(lat) || isNaN(lng)) return 0;
        return jarakKm(lat, lng) > batasKm ? null : 0;
    }

    function perbarui() {
        var ambil = pilihan('pickup_method');
        var diantar = ambil && ambil.value === 'kurir_kedai';
        document.getElementById('bagian-alamat').classList.toggle('hidden', !diantar);

        // Info jarak
        var info = document.getElementById('info-jarak');
        var lat = parseFloat(document.getElementById('latitude').value);
        var lng = parseFloat(document.getElementById('longitude').value);
        if (diantar && !isNaN(lat) && !isNaN(lng)) {
            var km = jarakKm(lat, lng);
            var gratis = km <= batasKm;
            info.textContent = 'Jarak dari kedai ± ' + km.toFixed(1).replace('.', ',') + ' km · ' +
                (gratis ? 'ongkir gratis' : 'ongkir mengikuti tarif ojol, akan dicek kedai');
            info.className = 'mt-2 rounded-lg px-3 py-2 text-sm ' + (gratis ? 'bg-green-50 text-green-800' : 'bg-amber-50 text-amber-900');
        } else {
            info.className = 'mt-2 hidden';
        }

        var ongkir = hitungOngkir();
        document.getElementById('ringkasan-ongkir').textContent = ongkir === null ? 'menunggu dicek' : (ongkir === 0 && diantar ? 'Gratis' : 'Rp 0');
        document.getElementById('ringkasan-total').textContent = rupiah(subtotal) + (ongkir === null ? ' + ongkir' : '');

        // Detail pembayaran & bukti
        var bayar = pilihan('payment_method_id');
        var tipe = bayar ? bayar.dataset.tipe : 'cash';
        form.querySelectorAll('[data-detail-bayar]').forEach(function (el) {
            el.classList.toggle('hidden', !bayar || el.dataset.detailBayar !== bayar.value);
        });
        document.getElementById('bagian-bukti').classList.toggle('hidden', tipe === 'cash');
        document.getElementById('ket-bukti').textContent = ongkir === null
            ? 'Boleh dikosongkan dulu. Bayar dan upload bukti setelah ongkir dicek kedai (dari halaman pesanan).'
            : 'Wajib. Bayar sesuai total, lalu upload buktinya. JPG, PNG, atau WEBP, maks 2 MB.';
    }

    form.addEventListener('change', perbarui);
    form.addEventListener('input', function (e) { if (e.target.id === 'latitude' || e.target.id === 'longitude') perbarui(); });

    // Tombol "pakai lokasi saya"
    document.getElementById('tombol-lokasi').addEventListener('click', function () {
        var pesan = document.getElementById('pesan-lokasi');
        if (!navigator.geolocation) { pesan.textContent = 'Browser ini tidak bisa membaca lokasi. Isi koordinat manual.'; return; }
        pesan.textContent = 'Mencari lokasi...';
        navigator.geolocation.getCurrentPosition(function (pos) {
            document.getElementById('latitude').value = pos.coords.latitude.toFixed(7);
            document.getElementById('longitude').value = pos.coords.longitude.toFixed(7);
            pesan.textContent = 'Lokasi ditemukan.';
            perbarui();
        }, function () {
            pesan.textContent = 'Lokasi tidak bisa dibaca (izin ditolak?). Isi koordinat manual dari Google Maps.';
        });
    });

    perbarui();
})();
</script>
@endsection
