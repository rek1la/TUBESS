@extends('layouts.panel')

@section('title', 'Akun Staf')

@section('content')
@include('owner.master._tabs')

<div class="mb-4 flex items-center justify-between">
    <p class="text-sm text-stone-500">Staf bisa melihat & memproses pesanan, tapi tidak bisa mengubah menu, laporan, atau pengaturan.</p>
    <a href="{{ route('owner.master.staf.create') }}" class="shrink-0 rounded-lg bg-orange-600 px-4 py-2 text-sm font-medium text-white hover:bg-orange-700">+ Tambah staf</a>
</div>

<div class="overflow-hidden rounded-xl bg-white shadow-sm">
    <table class="w-full text-left text-sm">
        <thead class="border-b border-stone-200 bg-stone-50 text-xs uppercase text-stone-500">
            <tr>
                <th class="px-4 py-3 font-medium">Nama</th>
                <th class="px-4 py-3 font-medium">Email</th>
                <th class="px-4 py-3 font-medium">No. telepon</th>
                <th class="px-4 py-3 font-medium">Status</th>
                <th class="px-4 py-3 text-right font-medium">Aksi</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($stafs as $staf)
                <tr class="{{ $staf->is_active ? '' : 'text-stone-400' }}">
                    <td class="px-4 py-3 font-medium">{{ $staf->name }}</td>
                    <td class="px-4 py-3">{{ $staf->email }}</td>
                    <td class="px-4 py-3">{{ $staf->phone }}</td>
                    <td class="px-4 py-3"><span class="rounded-full px-2 py-0.5 text-xs font-medium {{ $staf->is_active ? 'bg-green-100 text-green-800' : 'bg-stone-200 text-stone-600' }}">{{ $staf->is_active ? 'Aktif' : 'Nonaktif' }}</span></td>
                    <td class="px-4 py-3">
                        <div class="flex justify-end gap-2">
                            <a href="{{ route('owner.master.staf.edit', $staf) }}" class="rounded-lg border border-stone-300 px-3 py-1.5 text-xs font-medium text-stone-700 hover:bg-stone-100">Ubah</a>
                            <form method="POST" action="{{ route('owner.master.staf.destroy', $staf) }}" onsubmit="return confirm(@js('Hapus akun staf ' . $staf->name . '?'))">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="rounded-lg border border-red-200 px-3 py-1.5 text-xs font-medium text-red-700 hover:bg-red-50">Hapus</button>
                            </form>
                        </div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="px-4 py-10 text-center text-stone-500">Belum ada akun staf.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
@endsection
