@extends('layouts.panel')

@section('title', 'Menu Harian')

@section('content')
@php
    $tgl = $tanggal->toDateString();
    $sebelum = $tanggal->copy()->subDay()->toDateString();
    $sesudah = $tanggal->copy()->addDay()->toDateString();
@endphp

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Menu Harian</h1>
        <p class="text-sm text-stone-500">Centang menu dari histori yang dijual pada tanggal tertentu. Pelanggan hanya bisa memesan menu yang dicentang.</p>
    </div>
    <a href="{{ route('owner.menus.index') }}" class="text-sm font-semibold text-orange-700 hover:underline">Kelola histori menu →</a>
</div>

{{-- Ringkasan 7 hari --}}
<div class="mb-6 grid grid-cols-4 gap-2 sm:grid-cols-7">
    @foreach ($mingguIni as $hari)
        @php $aktif = $hari['tanggal']->isSameDay($tanggal); @endphp
        <a href="{{ route('owner.daily-menus.index', ['tanggal' => $hari['tanggal']->toDateString()]) }}"
           class="rounded-xl border p-3 text-center {{ $aktif ? 'border-orange-600 bg-orange-600 text-white' : 'border-stone-200 bg-white hover:border-orange-300' }}">
            <p class="text-xs {{ $aktif ? 'text-orange-100' : 'text-stone-500' }}">{{ $loop->first ? 'Hari ini' : $hari['tanggal']->translatedFormat('D') }}</p>
            <p class="text-lg font-bold">{{ $hari['tanggal']->translatedFormat('d') }}</p>
            <p class="text-xs {{ $aktif ? 'text-orange-100' : ($hari['jumlah'] ? 'text-green-700' : 'text-red-600') }}">
                {{ $hari['jumlah'] ? $hari['jumlah'] . ' menu' : 'belum diatur' }}
            </p>
        </a>
    @endforeach
</div>

{{-- Pilih tanggal --}}
<div class="mb-4 flex flex-wrap items-center gap-2 rounded-xl bg-white p-4 shadow-sm">
    <a href="{{ route('owner.daily-menus.index', ['tanggal' => $sebelum]) }}" class="rounded-lg border border-stone-300 px-3 py-2 text-sm hover:bg-stone-100" title="Hari sebelumnya">←</a>
    <form method="GET" action="{{ route('owner.daily-menus.index') }}" class="flex items-center gap-2">
        <input type="date" name="tanggal" value="{{ $tgl }}" onchange="this.form.submit()"
               class="rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500">
    </form>
    <a href="{{ route('owner.daily-menus.index', ['tanggal' => $sesudah]) }}" class="rounded-lg border border-stone-300 px-3 py-2 text-sm hover:bg-stone-100" title="Hari berikutnya">→</a>
    <p class="ml-1 font-semibold text-stone-900">{{ $tanggal->translatedFormat('l, d F Y') }}</p>

    @if ($bisaDiubah && $tanggalSebelumnya)
        <form method="POST" action="{{ route('owner.daily-menus.copy') }}" class="ml-auto"
              onsubmit="return confirm(@js('Ganti pilihan menu tanggal ini dengan menu ' . $tanggalSebelumnya->translatedFormat('l, d F Y') . '?'))">
            @csrf
            <input type="hidden" name="tanggal" value="{{ $tgl }}">
            <input type="hidden" name="dari" value="{{ $tanggalSebelumnya->toDateString() }}">
            <button type="submit" class="rounded-lg border border-stone-300 px-3 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">
                Salin dari {{ $tanggalSebelumnya->translatedFormat('D, d M') }}
            </button>
        </form>
    @endif
</div>

@unless ($bisaDiubah)
    <div class="mb-4 rounded-lg border border-stone-200 bg-stone-50 px-4 py-3 text-sm text-stone-600">
        Tanggal ini sudah lewat, jadi hanya bisa dilihat.
    </div>
@endunless

@error('tanggal') <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div> @enderror
@error('menu_ids.*') <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800">{{ $message }}</div> @enderror

@if ($categories->isEmpty())
    <div class="rounded-xl bg-white p-10 text-center text-stone-500 shadow-sm">
        Belum ada menu aktif. <a href="{{ route('owner.menus.create') }}" class="font-semibold text-orange-700 hover:underline">Tambah menu dulu</a>.
    </div>
@else
    <form method="POST" action="{{ route('owner.daily-menus.update') }}" id="form-menu-harian">
        @csrf
        @method('PUT')
        <input type="hidden" name="tanggal" value="{{ $tgl }}">

        {{-- Alat bantu --}}
        <div class="mb-4 flex flex-wrap items-center gap-2">
            <input type="search" id="cari-menu" placeholder="Cari menu..."
                   class="min-w-0 flex-1 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 sm:max-w-xs">
            @if ($bisaDiubah)
                <button type="button" data-pilih="semua" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100">Pilih semua</button>
                <button type="button" data-pilih="kosong" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm hover:bg-stone-100">Kosongkan</button>
            @endif
            <p class="text-sm text-stone-600"><span id="jumlah-terpilih" class="font-semibold text-stone-900">{{ count($terpilih) }}</span> menu dipilih</p>
        </div>

        <div class="space-y-6">
            @foreach ($categories as $category)
                <section data-kategori>
                    <h2 class="mb-2 text-sm font-semibold uppercase tracking-wide text-stone-500">{{ $category->name }}</h2>
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 xl:grid-cols-4">
                        @foreach ($category->menus as $menu)
                            <label data-menu="{{ strtolower($menu->name) }}"
                                   class="flex cursor-pointer items-center gap-3 rounded-xl border-2 bg-white p-3 transition has-checked:border-orange-500 has-checked:bg-orange-50 {{ $bisaDiubah ? 'border-stone-200 hover:border-orange-300' : 'cursor-default border-stone-200 opacity-80' }}">
                                <input type="checkbox" name="menu_ids[]" value="{{ $menu->id }}"
                                       @checked(in_array($menu->id, old('menu_ids', $terpilih)))
                                       @disabled(! $bisaDiubah)
                                       class="h-5 w-5 shrink-0 accent-orange-600">
                                @if ($menu->photoUrl())
                                    <img src="{{ $menu->photoUrl() }}" alt="" class="h-11 w-11 shrink-0 rounded-lg object-cover">
                                @else
                                    <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-orange-100 font-bold text-orange-700">{{ mb_substr($menu->name, 0, 1) }}</div>
                                @endif
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-stone-900">{{ $menu->name }}</p>
                                    <p class="text-xs text-stone-500">Rp {{ number_format($menu->price, 0, ',', '.') }}</p>
                                </div>
                            </label>
                        @endforeach
                    </div>
                </section>
            @endforeach
        </div>

        @if ($bisaDiubah)
            {{-- Tombol simpan menempel di bawah layar supaya selalu terlihat --}}
            <div class="sticky bottom-0 -mx-4 mt-6 border-t border-stone-200 bg-stone-100/95 px-4 py-3 sm:-mx-6 sm:px-6 lg:-mx-8 lg:px-8">
                <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">
                    Simpan menu {{ $tanggal->isSameDay($hariIni) ? 'hari ini' : $tanggal->translatedFormat('D, d M') }}
                </button>
            </div>
        @endif
    </form>

    <script>
        (function () {
            var form = document.getElementById('form-menu-harian');
            var kotak = form.querySelectorAll('input[name="menu_ids[]"]');
            var teksJumlah = document.getElementById('jumlah-terpilih');

            function hitung() {
                teksJumlah.textContent = form.querySelectorAll('input[name="menu_ids[]"]:checked').length;
            }
            kotak.forEach(function (k) { k.addEventListener('change', hitung); });

            // Tombol pilih semua / kosongkan (hanya menu yang sedang terlihat)
            form.querySelectorAll('[data-pilih]').forEach(function (tombol) {
                tombol.addEventListener('click', function () {
                    var centang = tombol.dataset.pilih === 'semua';
                    form.querySelectorAll('[data-menu]').forEach(function (label) {
                        if (!label.hidden) label.querySelector('input').checked = centang;
                    });
                    hitung();
                });
            });

            // Cari menu: sembunyikan yang namanya tidak cocok
            document.getElementById('cari-menu').addEventListener('input', function (e) {
                var kata = e.target.value.trim().toLowerCase();
                form.querySelectorAll('[data-kategori]').forEach(function (bagian) {
                    var adaYangTampil = false;
                    bagian.querySelectorAll('[data-menu]').forEach(function (label) {
                        var cocok = label.dataset.menu.indexOf(kata) !== -1;
                        label.hidden = !cocok;
                        if (cocok) adaYangTampil = true;
                    });
                    bagian.hidden = !adaYangTampil;
                });
            });
        })();
    </script>
@endif
@endsection
