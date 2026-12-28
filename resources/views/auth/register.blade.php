@extends('layouts.guest')

@section('title', 'Daftar')

@section('content')
<h1 class="text-2xl font-bold text-stone-900">Daftar akun</h1>
<p class="mt-1 text-sm text-stone-500">Untuk pelanggan. Nanti bisa masuk pakai email atau no. telepon.</p>

<form method="POST" action="{{ route('register') }}" class="mt-6 space-y-4">
    @csrf

    <div>
        <label for="name" class="block text-sm font-medium text-stone-700">Nama</label>
        <input id="name" name="name" type="text" value="{{ old('name') }}" autofocus autocomplete="name"
               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
        @error('name')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="phone" class="block text-sm font-medium text-stone-700">No. telepon (WhatsApp)</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" autocomplete="tel" placeholder="08xxxxxxxxxx"
               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
        @error('phone')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="email" class="block text-sm font-medium text-stone-700">Email <span class="font-normal text-stone-400">(opsional)</span></label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" placeholder="nama@email.com"
               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
        @error('email')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
        <x-password-input id="password" name="password" autocomplete="new-password" />
        <p class="mt-1 text-xs text-stone-500">Minimal 8 karakter.</p>
        @error('password')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password_confirmation" class="block text-sm font-medium text-stone-700">Ulangi password</label>
        <x-password-input id="password_confirmation" name="password_confirmation" autocomplete="new-password" />
    </div>

    <button type="submit" class="w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Daftar</button>
</form>

<p class="mt-6 text-center text-sm text-stone-600">
    Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-orange-700 hover:underline">Masuk</a>
</p>
@endsection
