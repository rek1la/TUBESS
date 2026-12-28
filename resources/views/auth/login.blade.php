@extends('layouts.guest')

@section('title', 'Masuk')

@section('content')
<h1 class="text-2xl font-bold text-stone-900">Masuk</h1>
<p class="mt-1 text-sm text-stone-500">Pelanggan, staf, dan owner masuk dari halaman yang sama.</p>

@if (session('status'))
    <div class="mt-6 rounded-lg bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
@endif

<form method="POST" action="{{ route('login') }}" class="mt-6 space-y-4">
    @csrf

    <div>
        <label for="login" class="block text-sm font-medium text-stone-700">Email atau no. telepon</label>
        <input id="login" name="login" type="text" value="{{ old('login') }}" autofocus autocomplete="username"
               placeholder="nama@email.com atau 0812xxxxxxxx"
               class="mt-1 block w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
        @error('login')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div>
        <label for="password" class="block text-sm font-medium text-stone-700">Password</label>
        <x-password-input id="password" name="password" autocomplete="current-password" />
        @error('password')
            <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <label class="flex items-center gap-2 text-sm text-stone-600">
        <input type="checkbox" name="remember" class="rounded border-stone-300 accent-orange-600">
        Ingat saya
    </label>

    <button type="submit" class="w-full rounded-lg bg-orange-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-orange-700">Masuk</button>
</form>

<p class="mt-6 text-center text-sm text-stone-600">
    Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-orange-700 hover:underline">Daftar sebagai pelanggan</a>
</p>
@endsection
