@extends('layouts.panel')

@section('title', 'Laporan Penjualan')

@section('content')
@php
    $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.');
    $q = ['dari' => $dari->toDateString(), 'sampai' => $sampai->toDateString()];
    $hariIni = now()->startOfDay();
    $pilihan = [
        'Hari ini' => [$hariIni, $hariIni],
        '7 hari terakhir' => [$hariIni->copy()->subDays(6), $hariIni],
        'Bulan ini' => [$hariIni->copy()->startOfMonth(), $hariIni],
        'Bulan lalu' => [$hariIni->copy()->subMonthNoOverflow()->startOfMonth(), $hariIni->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
    ];
    $maxOmzet = max(1, $perHari->max('omzet'));
@endphp

<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Laporan Penjualan</h1>
        <p class="text-sm text-stone-500">{{ $dari->translatedFormat('d F Y') }} – {{ $sampai->translatedFormat('d F Y') }} · berdasarkan tanggal kirim</p>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('owner.laporan.csv', $q) }}" class="rounded-lg border border-stone-300 bg-white px-4 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Unduh CSV (Excel)</a>
        <a href="{{ route('owner.laporan.cetak', $q) }}" target="_blank" class="rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">Cetak / Simpan PDF</a>
    </div>
</div>

{{-- Pilih rentang --}}
<form method="GET" action="{{ route('owner.laporan.index') }}" class="mb-6 flex flex-wrap items-center gap-2 rounded-xl bg-white p-4 shadow-sm">
    @foreach ($pilihan as $label => [$a, $b])
        @php $aktif = $a->isSameDay($dari) && $b->isSameDay($sampai); @endphp
        <a href="{{ route('owner.laporan.index', ['dari' => $a->toDateString(), 'sampai' => $b->toDateString()]) }}"
           class="rounded-full px-3 py-1.5 text-sm {{ $aktif ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">{{ $label }}</a>
    @endforeach
    <div class="ml-auto flex flex-wrap items-center gap-2 text-sm">
        <input type="date" name="dari" value="{{ $dari->toDateString() }}" class="rounded-lg border border-stone-300 px-3 py-1.5 outline-none focus:border-orange-500">
        <span class="text-stone-500">s.d.</span>
        <input type="date" name="sampai" value="{{ $sampai->toDateString() }}" class="rounded-lg border border-stone-300 px-3 py-1.5 outline-none focus:border-orange-500">
        <button type="submit" class="rounded-lg bg-stone-900 px-4 py-1.5 font-medium text-white hover:bg-stone-700">Tampilkan</button>
    </div>
</form>

{{-- Ringkasan --}}
<div class="grid grid-cols-2 gap-4 xl:grid-cols-4">
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Omzet (lunas)</p>
        <p class="mt-2 text-2xl font-bold text-stone-900">{{ $rp($ringkasan['omzet']) }}</p>
        <p class="mt-1 text-xs text-stone-500">rata-rata {{ $rp($ringkasan['rata_rata']) }} / pesanan</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Pesanan</p>
        <p class="mt-2 text-2xl font-bold text-stone-900">{{ $ringkasan['pesanan'] }}</p>
        <p class="mt-1 text-xs text-stone-500">{{ $ringkasan['dibatalkan'] }} dibatalkan (tidak dihitung)</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Porsi terjual</p>
        <p class="mt-2 text-2xl font-bold text-stone-900">{{ number_format($ringkasan['porsi'], 0, ',', '.') }}</p>
        <p class="mt-1 text-xs text-stone-500">dari {{ $perMenu->count() }} jenis menu</p>
    </div>
    <div class="rounded-xl bg-white p-5 shadow-sm">
        <p class="text-sm text-stone-500">Belum lunas</p>
        <p class="mt-2 text-2xl font-bold text-red-700">{{ $rp($ringkasan['belum_lunas']) }}</p>
        <p class="mt-1 text-xs text-stone-500">{{ $ringkasan['jumlah_belum_lunas'] }} pesanan</p>
    </div>
</div>

<div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-5">
    {{-- Per hari --}}
    <div class="rounded-xl bg-white p-5 shadow-sm xl:col-span-3">
        <h2 class="font-semibold text-stone-900">Penjualan per hari</h2>
        <div class="mt-4 max-h-[480px] overflow-y-auto">
            <table class="w-full text-left text-sm">
                <thead class="sticky top-0 border-b border-stone-200 bg-white text-xs uppercase text-stone-500">
                    <tr>
                        <th class="py-2 pr-3 font-medium">Tanggal</th>
                        <th class="py-2 pr-3 text-right font-medium">Pesanan</th>
                        <th class="py-2 pr-3 text-right font-medium">Porsi</th>
                        <th class="py-2 pr-3 text-right font-medium">Omzet</th>
                        <th class="w-1/3 py-2 font-medium"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($perHari as $hari)
                        <tr class="{{ $hari['pesanan'] ? '' : 'text-stone-400' }}">
                            <td class="py-2 pr-3 whitespace-nowrap">{{ $hari['tanggal']->translatedFormat('D, d M') }}</td>
                            <td class="py-2 pr-3 text-right">{{ $hari['pesanan'] }}</td>
                            <td class="py-2 pr-3 text-right">{{ $hari['porsi'] }}</td>
                            <td class="py-2 pr-3 text-right whitespace-nowrap">{{ $rp($hari['omzet']) }}</td>
                            <td class="py-2"><div class="h-2 rounded-full bg-orange-400" style="width: {{ round($hari['omzet'] / $maxOmzet * 100) }}%"></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-6 xl:col-span-2">
        {{-- Per menu --}}
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-stone-900">Penjualan per menu</h2>
            <table class="mt-4 w-full text-left text-sm">
                <thead class="border-b border-stone-200 text-xs uppercase text-stone-500">
                    <tr><th class="py-2 pr-3 font-medium">Menu</th><th class="py-2 pr-3 text-right font-medium">Porsi</th><th class="py-2 text-right font-medium">Penjualan</th></tr>
                </thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($perMenu as $menu)
                        <tr>
                            <td class="py-2 pr-3">{{ $menu->name }}</td>
                            <td class="py-2 pr-3 text-right">{{ $menu->porsi }}</td>
                            <td class="py-2 text-right whitespace-nowrap">{{ $rp($menu->penjualan) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="py-6 text-center text-stone-500">Belum ada penjualan.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{-- Per metode bayar --}}
        <div class="rounded-xl bg-white p-5 shadow-sm">
            <h2 class="font-semibold text-stone-900">Omzet per metode bayar</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($perMetode as $metode)
                    <li class="flex justify-between">
                        <span>{{ $metode->name }} <span class="text-stone-500">· {{ $metode->pesanan }} pesanan</span></span>
                        <span class="font-semibold">{{ $rp($metode->omzet) }}</span>
                    </li>
                @empty
                    <li class="text-stone-500">Belum ada pesanan lunas.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
@endsection
