<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Panel') · {{ \App\Support\Pengaturan::namaToko() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-800 antialiased">
@php
    // Menu samping berbeda untuk owner dan staf.
    // 'route'  = nama route halaman itu (null = halamannya belum dibuat)
    // 'active' = pola nama route yang membuat menu ini menyala (contoh: semua halaman owner.menus.*)
    $user = auth()->user();
    $nav = $user->role === 'owner'
        ? [
            ['label' => 'Dashboard', 'route' => 'owner.dashboard', 'active' => 'owner.dashboard'],
            ['label' => 'Pesanan', 'route' => 'kelola.pesanan.index', 'active' => 'kelola.pesanan.*'],
            ['label' => 'Menu Harian', 'route' => 'owner.daily-menus.index', 'active' => 'owner.daily-menus.*'],
            ['label' => 'Histori Menu', 'route' => 'owner.menus.index', 'active' => 'owner.menus.*'],
            ['label' => 'Kategori Menu', 'route' => 'owner.categories.index', 'active' => 'owner.categories.*'],
            ['label' => 'Laporan', 'route' => 'owner.laporan.index', 'active' => 'owner.laporan.*'],
            ['label' => 'Data Master', 'route' => 'owner.master.pembayaran.index', 'active' => 'owner.master.*'],
            ['label' => 'Pengaturan', 'route' => 'owner.pengaturan.index', 'active' => 'owner.pengaturan.*'],
        ]
        : [
            ['label' => 'Dashboard', 'route' => 'staf.dashboard', 'active' => 'staf.dashboard'],
            ['label' => 'Pesanan', 'route' => 'kelola.pesanan.index', 'active' => 'kelola.pesanan.*'],
            ['label' => 'Antar Hari Ini', 'route' => 'kelola.antar', 'active' => 'kelola.antar'],
        ];
@endphp
<div class="flex min-h-screen">

    {{-- Sidebar (layar laptop) --}}
    <aside class="sticky top-0 hidden h-screen w-60 shrink-0 flex-col self-start overflow-y-auto bg-stone-900 text-stone-300 lg:flex">
        <div class="px-6 py-6">
            <p class="text-lg font-bold text-white">{{ \App\Support\Pengaturan::namaToko() }}</p>
            <p class="text-xs text-stone-400">Panel {{ $user->role === 'owner' ? 'Owner' : 'Staf' }}</p>
        </div>
        <nav class="flex-1 space-y-1 px-3 text-sm">
            @foreach ($nav as $item)
                <a href="{{ $item['route'] ? route($item['route']) : '#' }}"
                   class="flex items-center rounded-lg px-3 py-2 {{ $item['active'] && request()->routeIs($item['active']) ? 'bg-orange-600 font-medium text-white' : 'hover:bg-stone-800 hover:text-white' }}">{{ $item['label'] }}</a>
            @endforeach
        </nav>
        <div class="border-t border-stone-800 px-6 py-4 text-sm">
            <p class="font-medium text-white">{{ $user->name }}</p>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="mt-1 text-xs text-stone-400 hover:text-white">Keluar</button>
            </form>
        </div>
    </aside>

    <div class="flex min-w-0 flex-1 flex-col">
        {{-- Menu atas (layar HP) --}}
        <header class="bg-stone-900 text-stone-300 lg:hidden">
            <div class="flex items-center justify-between px-4 py-3">
                <p class="font-bold text-white">{{ \App\Support\Pengaturan::namaToko() }}</p>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="text-xs text-stone-400">Keluar</button>
                </form>
            </div>
            <nav class="flex gap-2 overflow-x-auto px-4 pb-3 text-sm whitespace-nowrap">
                @foreach ($nav as $item)
                    <a href="{{ $item['route'] ? route($item['route']) : '#' }}"
                       class="rounded-full px-3 py-1 {{ $item['active'] && request()->routeIs($item['active']) ? 'bg-orange-600 text-white' : 'bg-stone-800' }}">{{ $item['label'] }}</a>
                @endforeach
            </nav>
        </header>

        <main class="flex-1 p-4 sm:p-6 lg:p-8">
            {{-- Pesan berhasil / gagal setelah simpan, ubah, hapus --}}
            @if (session('status'))
                <div class="mb-6 rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm text-green-800">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-6 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ session('error') }}</div>
            @endif

            @yield('content')
        </main>
    </div>
</div>
</body>
</html>
