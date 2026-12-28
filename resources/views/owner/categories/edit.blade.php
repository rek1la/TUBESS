@extends('layouts.panel')

@section('title', 'Ubah Kategori')

@section('content')
<div class="mb-6">
    <a href="{{ route('owner.categories.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Kategori Menu</a>
    <h1 class="mt-1 text-2xl font-bold text-stone-900">Ubah kategori</h1>
</div>

<form method="POST" action="{{ route('owner.categories.update', $category) }}" class="max-w-md rounded-xl bg-white p-5 shadow-sm">
    @csrf
    @method('PUT')
    <label for="name" class="block text-sm font-medium text-stone-700">Nama kategori</label>
    <input id="name" name="name" type="text" value="{{ old('name', $category->name) }}"
           class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
    @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
    <div class="mt-4 flex gap-3">
        <button type="submit" class="rounded-lg bg-orange-600 px-5 py-2 text-sm font-semibold text-white hover:bg-orange-700">Simpan</button>
        <a href="{{ route('owner.categories.index') }}" class="rounded-lg border border-stone-300 px-5 py-2 text-sm font-medium text-stone-700 hover:bg-stone-100">Batal</a>
    </div>
</form>
@endsection
