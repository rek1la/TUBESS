<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Masuk') · {{ \App\Support\Pengaturan::namaToko() }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 font-sans text-stone-800 antialiased">
<div class="flex min-h-screen">
    {{-- Panel kiri (hanya di layar lebar) --}}
    <div class="hidden w-1/2 flex-col justify-between bg-stone-900 p-12 text-white lg:flex">
        <p class="text-xl font-bold">{{ \App\Support\Pengaturan::namaToko() }}</p>
        <div>
            <p class="text-4xl font-bold leading-tight">Pesan menu harian<br>dan pre-order<br><span class="text-orange-500">tanpa ribet chat.</span></p>
            <p class="mt-4 max-w-sm text-stone-400">Lihat menu hari ini, pesan, lalu pantau status pesananmu langsung dari sini.</p>
        </div>
        <p class="text-sm text-stone-500"> </p>
    </div>

    {{-- Form --}}
    <div class="flex flex-1 items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <p class="mb-8 text-xl font-bold text-stone-900 lg:hidden">{{ \App\Support\Pengaturan::namaToko() }}</p>
            @yield('content')
        </div>
    </div>
</div>
</body>
</html>
