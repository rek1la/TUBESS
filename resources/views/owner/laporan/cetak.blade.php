<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penjualan {{ $dari->format('d-m-Y') }} sd {{ $sampai->format('d-m-Y') }}</title>
    {{-- Halaman cetak memakai CSS sendiri supaya rapi di kertas A4, tanpa Tailwind --}}
    <style>
        @page { size: A4; margin: 16mm 14mm; }
        * { box-sizing: border-box; }
        body { font-family: Arial, Helvetica, sans-serif; font-size: 11pt; color: #1c1917; margin: 0; }
        .alat { background: #f5f5f4; padding: 12px 16px; display: flex; gap: 12px; align-items: center; border-bottom: 1px solid #e7e5e4; }
        .alat button { background: #ea580c; color: #fff; border: 0; padding: 8px 16px; border-radius: 6px; font-size: 10.5pt; cursor: pointer; }
        .alat span { color: #57534e; font-size: 10pt; }
        .kertas { max-width: 190mm; margin: 0 auto; padding: 8mm 0; }
        h1 { font-size: 16pt; margin: 0; }
        .sub { color: #57534e; margin: 2px 0 14px; }
        .ringkas { display: grid; grid-template-columns: repeat(4, 1fr); gap: 8px; margin-bottom: 16px; }
        .ringkas div { border: 1px solid #d6d3d1; border-radius: 6px; padding: 8px 10px; }
        .ringkas small { color: #57534e; display: block; }
        .ringkas b { font-size: 12.5pt; }
        h2 { font-size: 12pt; margin: 18px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { border-bottom: 1px solid #e7e5e4; padding: 5px 6px; text-align: left; font-size: 10.5pt; }
        th { background: #f5f5f4; font-weight: bold; }
        .kanan { text-align: right; }
        tfoot td { font-weight: bold; border-top: 2px solid #1c1917; }
        .kaki { margin-top: 20px; color: #78716c; font-size: 9.5pt; }
        tr { page-break-inside: avoid; }
        @media print { .alat { display: none; } .kertas { padding: 0; } }
    </style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp

<div class="alat">
    <button type="button" onclick="window.print()">Cetak / Simpan sebagai PDF</button>
    <span>Di jendela cetak, pilih tujuan <b>"Save as PDF"</b> untuk menyimpan file PDF.</span>
</div>

<div class="kertas">
    <h1>Laporan Penjualan · {{ \App\Support\Pengaturan::namaToko() }}</h1>
    <p class="sub">Periode {{ $dari->translatedFormat('d F Y') }} – {{ $sampai->translatedFormat('d F Y') }} (berdasarkan tanggal kirim)</p>

    <div class="ringkas">
        <div><small>Omzet (lunas)</small><b>{{ $rp($ringkasan['omzet']) }}</b></div>
        <div><small>Pesanan</small><b>{{ $ringkasan['pesanan'] }}</b></div>
        <div><small>Porsi terjual</small><b>{{ number_format($ringkasan['porsi'], 0, ',', '.') }}</b></div>
        <div><small>Belum lunas</small><b>{{ $rp($ringkasan['belum_lunas']) }}</b></div>
    </div>

    <h2>Penjualan per hari</h2>
    <table>
        <thead><tr><th>Tanggal</th><th class="kanan">Pesanan</th><th class="kanan">Porsi</th><th class="kanan">Omzet</th></tr></thead>
        <tbody>
            @foreach ($perHari as $hari)
                <tr>
                    <td>{{ $hari['tanggal']->translatedFormat('l, d M Y') }}</td>
                    <td class="kanan">{{ $hari['pesanan'] }}</td>
                    <td class="kanan">{{ $hari['porsi'] }}</td>
                    <td class="kanan">{{ $rp($hari['omzet']) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot><tr>
            <td>Total</td>
            <td class="kanan">{{ $perHari->sum('pesanan') }}</td>
            <td class="kanan">{{ $perHari->sum('porsi') }}</td>
            <td class="kanan">{{ $rp($perHari->sum('omzet')) }}</td>
        </tr></tfoot>
    </table>

    <h2>Penjualan per menu</h2>
    <table>
        <thead><tr><th>Menu</th><th class="kanan">Porsi</th><th class="kanan">Penjualan</th></tr></thead>
        <tbody>
            @forelse ($perMenu as $menu)
                <tr><td>{{ $menu->name }}</td><td class="kanan">{{ $menu->porsi }}</td><td class="kanan">{{ $rp($menu->penjualan) }}</td></tr>
            @empty
                <tr><td colspan="3">Belum ada penjualan.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Omzet per metode bayar</h2>
    <table>
        <thead><tr><th>Metode</th><th class="kanan">Pesanan</th><th class="kanan">Omzet</th></tr></thead>
        <tbody>
            @forelse ($perMetode as $metode)
                <tr><td>{{ $metode->name }}</td><td class="kanan">{{ $metode->pesanan }}</td><td class="kanan">{{ $rp($metode->omzet) }}</td></tr>
            @empty
                <tr><td colspan="3">Belum ada pesanan lunas.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="kaki">Dicetak {{ now()->translatedFormat('d F Y, H:i') }} oleh {{ auth()->user()->name }}. Pesanan yang dibatalkan tidak dihitung. "Penjualan per menu" menghitung semua pesanan yang tidak dibatalkan, termasuk yang belum lunas.</p>
</div>
</body>
</html>
