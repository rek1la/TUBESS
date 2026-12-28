@extends('layouts.panel')

@section('title', 'Kategori Menu')

@section('content')
@include('owner.master._tabs')
<p class="-mt-2 mb-4 text-sm text-stone-500">Kelompok menu, misalnya Makanan Berat, Lauk, Minuman.</p>

<div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
    {{-- Tambah kategori --}}
    <form method="POST" action="{{ route('owner.categories.store') }}" class="h-fit rounded-xl bg-white p-5 shadow-sm">
        @csrf
        <h2 class="font-semibold text-stone-900">Tambah kategori</h2>
        <label for="name" class="mt-4 block text-sm font-medium text-stone-700">Nama kategori</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" placeholder="contoh: Camilan"
               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        <button type="submit" class="mt-4 w-full rounded-lg bg-orange-600 px-4 py-2 text-sm font-semibold text-white hover:bg-orange-700">Tambah</button>
    </form>

    {{-- Daftar kategori --}}
    <div class="overflow-hidden rounded-xl bg-white shadow-sm lg:col-span-2">
        <table class="w-full text-left text-sm">
            <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
                <tr>
                    <th class="px-4 py-3 font-medium">Kategori</th>
                    <th class="px-4 py-3 text-right font-medium">Jumlah menu</th>
                    <th class="px-4 py-3 text-right font-medium">Aksi</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @forelse ($categories as $category)
                    <tr>
                        <td class="px-4 py-3 font-medium text-stone-900">{{ $category->name }}</td>
                        <td class="px-4 py-3 text-right">
                            <a href="{{ route('owner.menus.index', ['kategori' => $category->id]) }}" class="text-orange-700 hover:underline">{{ $category->menus_count }} menu</a>
                        </td>
                        <td class="px-4 py-3">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('owner.categories.edit', $category) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">Ubah</a>
                                <form method="POST" action="{{ route('owner.categories.destroy', $category) }}"
                                      onsubmit="return confirm(@js('Hapus kategori ' . $category->name . '?'))">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="3" class="px-4 py-10 text-center text-stone-500">Belum ada kategori. Tambahkan dari form di samping.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
