@extends('layouts.panel')

@section('title', 'Data Pelanggan')

@section('content')
@include('owner.master._tabs')

<form method="GET" action="{{ route('owner.master.pelanggan.index') }}" class="mb-4 grid grid-cols-1 gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-5">
    <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, no. telepon, email"
           class="rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 xl:col-span-2">
    <select name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500">
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>
    <select name="urut" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500">
        <option value="terbaru" @selected($pilihUrut === 'terbaru')>Terbaru daftar</option>
        <option value="nama" @selected($pilihUrut === 'nama')>Nama A–Z</option>
        <option value="paling_sering" @selected($pilihUrut === 'paling_sering')>Paling sering pesan</option>
        <option value="belanja_terbanyak" @selected($pilihUrut === 'belanja_terbanyak')>Belanja terbanyak</option>
    </select>
    <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Terapkan</button>
</form>

<div class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Pelanggan</th>
                    <th class="px-4 py-3 font-medium">Kontak</th>
                    <th class="px-4 py-3 text-right font-medium">Pesanan</th>
                    <th class="px-4 py-3 text-right font-medium">Belanja (lunas)</th>
                    <th class="px-4 py-3 font-medium">Kirim terakhir</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($pelanggan as $p)
                    <tr class="{{ $p->is_active ? '' : 'text-stone-400' }}">
                        <td class="px-4 py-3">
                            <p class="font-medium">{{ $p->name }}</p>
                            <p class="text-xs text-stone-500">daftar {{ $p->created_at?->translatedFormat('d M Y') }}</p>
                        </td>
                        <td class="px-4 py-3">
                            <p>{{ $p->phone }}</p>
                            <p class="text-xs text-stone-500">{{ $p->email ?? '—' }}</p>
                        </td>
                        <td class="px-4 py-3 text-right">{{ $p->orders_count }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($p->orders_sum_total ?? 0, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 whitespace-nowrap">{{ $p->orders_max_delivery_date ? \Illuminate\Support\Carbon::parse($p->orders_max_delivery_date)->translatedFormat('d M Y') : '—' }}</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('owner.master.pelanggan.toggle', $p) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" title="Klik untuk {{ $p->is_active ? 'menonaktifkan' : 'mengaktifkan' }}"
                                        class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $p->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-stone-200 text-stone-600 hover:bg-stone-300' }}">
                                    {{ $p->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('owner.master.pelanggan.edit', $p) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">Ubah</a>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="px-4 py-10 text-center text-stone-500">Tidak ada pelanggan yang cocok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<p class="mt-2 text-xs text-stone-500">Pelanggan yang dinonaktifkan tidak bisa login, tapi riwayat pesanannya tetap tersimpan.</p>
<div class="mt-4">{{ $pelanggan->links() }}</div>
@endsection
