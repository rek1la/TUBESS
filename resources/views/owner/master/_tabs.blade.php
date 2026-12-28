{{-- Judul + tab Data Master --}}
<div class="mb-6">
    <h1 class="text-2xl font-bold text-stone-900">Data Master</h1>
    <nav class="mt-4 flex gap-1 overflow-x-auto border-b border-stone-200 text-sm whitespace-nowrap">
        @foreach ([
            ['Metode Pembayaran', 'owner.master.pembayaran.index', 'owner.master.pembayaran.*'],
            ['Akun Staf', 'owner.master.staf.index', 'owner.master.staf.*'],
            ['Pelanggan', 'owner.master.pelanggan.index', 'owner.master.pelanggan.*'],
            ['Kategori Menu', 'owner.categories.index', 'owner.categories.*'],
        ] as [$label, $rute, $pola])
            <a href="{{ route($rute) }}"
               class="-mb-px border-b-2 px-4 py-2 {{ request()->routeIs($pola) ? 'border-orange-600 font-semibold text-orange-700' : 'border-transparent text-stone-600 hover:text-stone-900' }}">{{ $label }}</a>
        @endforeach
    </nav>
</div>
