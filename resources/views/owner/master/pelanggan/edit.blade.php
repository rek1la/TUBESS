@extends('layouts.panel')

@section('title', 'Ubah Pelanggan')

@section('content')
@php $kelasInput = 'mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200'; @endphp

<a href="{{ route('owner.master.pelanggan.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Data Pelanggan</a>
<h1 class="mt-1 mb-6 text-2xl font-bold text-stone-900">Ubah data: {{ $pelanggan->name }}</h1>

<form method="POST" action="{{ route('owner.master.pelanggan.update', $pelanggan) }}" class="max-w-xl space-y-4 rounded-xl bg-white p-5 shadow-sm">
    @csrf
    @method('PUT')
    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name', $pelanggan->name) }}" class="{{ $kelasInput }}">
        @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="phone" class="block text-sm font-medium text-stone-700">No. telepon</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone', $pelanggan->phone) }}" class="{{ $kelasInput }}">
        @error('phone') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <div>
        <label for="email" class="block text-sm font-medium text-stone-700">Email <span class="font-normal text-stone-400">(opsional)</span></label>
        <input id="email" name="email" type="email" value="{{ old('email', $pelanggan->email) }}" class="{{ $kelasInput }}">
        @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    </div>
    <p class="text-xs text-stone-500">Password pelanggan tidak bisa dilihat atau diubah dari sini.</p>
    <div class="flex gap-3 pt-2">
        <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan</button>
        <a href="{{ route('owner.master.pelanggan.index') }}" class="rounded-lg border border-stone-300 px-5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Batal</a>
    </div>
</form>
@endsection
