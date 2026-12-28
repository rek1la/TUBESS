@extends('layouts.panel')

@section('title', $staf->exists ? 'Ubah Staf' : 'Tambah Staf')

@section('content')
@php $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200'; @endphp

<a href="{{ route('owner.master.staf.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Akun Staf</a>
<h1 class="mt-1 mb-6 text-2xl font-bold text-stone-900">{{ $staf->exists ? 'Ubah akun: ' . $staf->name : 'Tambah akun staf' }}</h1>

<form method="POST" action="{{ $staf->exists ? route('owner.master.staf.update', $staf) : route('owner.master.staf.store') }}"
      class="max-w-xl space-y-4 rounded-xl bg-white p-5 shadow-sm">
    @csrf
    @if ($staf->exists) @method('PUT') @endif

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name', $staf->name) }}" class="{{ $kelasInput }}">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="email" class="block text-sm font-medium text-stone-700">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email', $staf->email) }}" class="{{ $kelasInput }}">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="phone" class="block text-sm font-medium text-stone-700">No. telepon</label>
            <input id="phone" name="phone" type="tel" value="{{ old('phone', $staf->phone) }}" placeholder="08xxxxxxxxxx" class="{{ $kelasInput }}">
            @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>
    <div class="grid gap-4 sm:grid-cols-2">
        <div>
            <label for="password" class="block text-sm font-medium text-stone-700">{{ $staf->exists ? 'Password baru' : 'Password' }}</label>
            <x-password-input id="password" name="password" autocomplete="new-password" />
            <p class="mt-1 text-xs text-stone-500">{{ $staf->exists ? 'Kosongkan kalau tidak diganti.' : 'Minimal 8 karakter.' }}</p>
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-stone-700">Ulangi password</label>
            <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" />
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm text-stone-700">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $staf->is_active)) class="h-4 w-4 accent-orange-600">
        Aktif (bisa login)
    </label>

    <div class="flex gap-3 pt-2">
        <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan</button>
        <a href="{{ route('owner.master.staf.index') }}" class="rounded-lg border border-stone-300 px-5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Batal</a>
    </div>
</form>
@endsection
