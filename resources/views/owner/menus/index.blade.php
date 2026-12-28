@extends('layouts.panel')

@section('title', 'Histori Menu')

@section('content')
<div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
    <div>
        <h1 class="text-2xl font-bold text-stone-900">Histori Menu</h1>
        <p class="text-sm text-stone-500">Semua menu yang pernah dijual · {{ $totalAktif }} aktif dari {{ $totalSemua }} menu</p>
    </div>
    <a href="{{ route('owner.menus.create') }}" class="inline-flex w-fit items-center rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">+ Tambah menu</a>
</div>

{{-- Cari, filter, urutkan --}}
<form method="GET" action="{{ route('owner.menus.index') }}" class="mb-4 grid grid-cols-1 gap-3 rounded-xl bg-white p-4 shadow-sm sm:grid-cols-2 xl:grid-cols-6">
    <input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama menu..."
           class="rounded-lg border border-stone-300 px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200 xl:col-span-2">
    <select name="kategori" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500">
        <option value="">Semua kategori</option>
        @foreach ($categories as $category)
            <option value="{{ $category->id }}" @selected(request('kategori') == $category->id)>{{ $category->name }}</option>
        @endforeach
    </select>
    <select name="status" class="rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500">
        <option value="">Semua status</option>
        <option value="aktif" @selected(request('status') === 'aktif')>Aktif</option>
        <option value="nonaktif" @selected(request('status') === 'nonaktif')>Nonaktif</option>
    </select>
    <div class="flex gap-2 sm:col-span-2 xl:col-span-2">
        <select name="urut" class="min-w-0 flex-1 rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500">
            <option value="nama" @selected($pilihUrut === 'nama')>Nama A–Z</option>
            <option value="harga_termurah" @selected($pilihUrut === 'harga_termurah')>Harga termurah</option>
            <option value="harga_termahal" @selected($pilihUrut === 'harga_termahal')>Harga termahal</option>
            <option value="terbaru" @selected($pilihUrut === 'terbaru')>Terbaru ditambah</option>
        </select>
        <button type="submit" class="rounded-lg bg-stone-900 px-4 py-2 text-sm font-medium text-white hover:bg-stone-700">Terapkan</button>
    </div>
</form>

@if (request()->filled('cari') || request()->filled('kategori') || request()->filled('status'))
    <p class="mb-4 text-sm text-stone-600">
        Ditemukan {{ $menus->total() }} menu.
        <a href="{{ route('owner.menus.index') }}" class="font-semibold text-orange-700 hover:underline">Hapus filter</a>
    </p>
@endif

{{-- Tabel menu --}}
<div class="overflow-hidden rounded-xl bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Menu</th>
                    <th class="px-4 py-3 font-medium">Kategori</th>
                    <th class="px-4 py-3 text-right font-medium">Harga</th>
                    <th class="px-4 py-3 text-right font-medium">Pernah dipesan</th>
                    <th class="px-4 py-3 font-medium">Status</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($menus as $menu)
                    <tr class="{{ $menu->is_active ? '' : 'bg-stone-50 text-stone-500' }}">
                        <td class="px-4 py-3">
                            <div class="flex items-center gap-3">
                                @if ($menu->photoUrl())
                                    <img src="{{ $menu->photoUrl() }}" alt="{{ $menu->name }}" class="h-12 w-12 shrink-0 rounded-lg object-cover">
                                @else
                                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-orange-100 text-lg font-bold text-orange-700">{{ mb_substr($menu->name, 0, 1) }}</div>
                                @endif
                                <div class="min-w-0">
                                    <p class="font-medium text-stone-900">{{ $menu->name }}</p>
                                    @if ($menu->description)
                                        <p class="max-w-xs truncate text-xs text-stone-500">{{ $menu->description }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3">{{ $menu->category->name }}</td>
                        <td class="px-4 py-3 text-right whitespace-nowrap">Rp {{ number_format($menu->price, 0, ',', '.') }}</td>
                        <td class="px-4 py-3 text-right">{{ $menu->order_items_count }}×</td>
                        <td class="px-4 py-3">
                            <form method="POST" action="{{ route('owner.menus.toggle', $menu) }}">
                                @csrf
                                @method('PATCH')
                                <button type="submit" title="Klik untuk {{ $menu->is_active ? 'menonaktifkan' : 'mengaktifkan' }}"
                                        class="rounded-full px-2.5 py-0.5 text-xs font-medium {{ $menu->is_active ? 'bg-green-100 text-green-800 hover:bg-green-200' : 'bg-stone-200 text-stone-600 hover:bg-stone-300' }}">
                                    {{ $menu->is_active ? 'Aktif' : 'Nonaktif' }}
                                </button>
                            </form>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('owner.menus.edit', $menu) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">Ubah</a>
                                <form method="POST" action="{{ route('owner.menus.destroy', $menu) }}"
                                      onsubmit="return confirm(@js('Hapus menu ' . $menu->name . '?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="px-4 py-10 text-center text-stone-500">
                            Tidak ada menu yang cocok.
                            <a href="{{ route('owner.menus.create') }}" class="font-semibold text-orange-700 hover:underline">Tambah menu baru</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-4">
    {{ $menus->links() }}
</div>
@endsection
