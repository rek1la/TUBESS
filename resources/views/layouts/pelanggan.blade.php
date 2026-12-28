<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Beranda') · {{ \App\Support\Pengaturan::namaToko() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-800 antialiased">
@php
    $jumlahKeranjang = app(\App\Services\Keranjang::class)->jumlahItem();
    $navPelanggan = [
        ['label' => 'Beranda', 'route' => 'pelanggan.dashboard', 'active' => 'pelanggan.dashboard'],
        ['label' => 'Pesan', 'route' => 'pelanggan.pesan.index', 'active' => 'pelanggan.pesan.*'],
        ['label' => 'Pre-order', 'route' => 'pelanggan.preorder.index', 'active' => 'pelanggan.preorder.*'],
        ['label' => 'Pesanan saya', 'route' => 'pelanggan.pesanan.index', 'active' => 'pelanggan.pesanan.*'],
    ];
@endphp
<header class="sticky top-0 z-20 border-b border-stone-200 bg-white">
    <div class="mx-auto flex max-w-5xl items-center justify-between gap-3 px-4 py-3">
        <a href="{{ route('pelanggan.dashboard') }}" class="shrink-0 text-lg font-bold text-stone-900">{{ \App\Support\Pengaturan::namaToko() }}</a>
        <nav class="flex items-center gap-3 text-sm sm:gap-5">
            @foreach ($navPelanggan as $item)
                <a href="{{ route($item['route']) }}"
                   class="{{ request()->routeIs($item['active']) ? 'font-semibold text-orange-700' : 'text-stone-600 hover:text-stone-900' }} {{ $loop->first ? 'hidden sm:inline' : '' }}">{{ $item['label'] }}</a>
            @endforeach
            <a href="{{ route('pelanggan.keranjang.index') }}"
               class="flex items-center gap-1.5 rounded-full px-3 py-1 {{ request()->routeIs('pelanggan.keranjang.*', 'pelanggan.checkout.*') ? 'bg-orange-600 text-white' : 'bg-stone-100 text-stone-700 hover:bg-stone-200' }}">
                Keranjang
                @if ($jumlahKeranjang)
                    <span class="rounded-full px-1.5 text-xs font-bold {{ request()->routeIs('pelanggan.keranjang.*', 'pelanggan.checkout.*') ? 'bg-white text-orange-700' : 'bg-orange-600 text-white' }}">{{ $jumlahKeranjang }}</span>
                @endif
            </a>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="text-stone-500 hover:text-stone-900">Keluar</button>
            </form>
        </nav>
    </div>
</header>

<main class="mx-auto max-w-5xl px-4 py-6">
    @if (session('status'))
        <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
    @endif
    @if (session('error'))
        <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
    @endif
    @yield('content')
</main>
</body>
</html>
