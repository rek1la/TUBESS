{{--
    Kolom password dengan tombol mata untuk menampilkan / menyembunyikan isinya.
    Contoh pakai: <x-password-input id="password" name="password" autocomplete="current-password" />
--}}
@props(['id', 'name', 'autocomplete' => 'current-password'])

<div class="relative mt-1">
    <input id="{{ $id }}" name="{{ $name }}" type="password" autocomplete="{{ $autocomplete }}"
           class="block w-full rounded-lg border border-stone-300 bg-white py-2 pr-11 pl-3 text-sm outline-none focus:border-orange-500 focus:ring-2 focus:ring-orange-200">
    <button type="button" data-toggle-password="{{ $id }}" aria-label="Tampilkan password" title="Tampilkan password"
            class="absolute inset-y-0 right-0 flex items-center px-3 text-stone-400 hover:text-stone-700">
        {{-- ikon mata terbuka --}}
        <svg data-icon="show" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="h-5 w-5">
            <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
            <circle cx="12" cy="12" r="3"/>
        </svg>
        {{-- ikon mata dicoret --}}
        <svg data-icon="hide" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" class="hidden h-5 w-5">
            <path d="M10.6 5.1A10.4 10.4 0 0 1 12 5c6.4 0 10 7 10 7a17.6 17.6 0 0 1-3.1 4"/>
            <path d="M6.6 6.6C3.7 8.4 2 12 2 12s3.6 7 10 7a9.7 9.7 0 0 0 5.4-1.6"/>
            <path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>
            <path d="M3 3l18 18"/>
        </svg>
    </button>
</div>

@once
    <script>
        // Satu skrip untuk semua tombol mata di halaman
        document.addEventListener('click', function (event) {
            var tombol = event.target.closest('[data-toggle-password]');
            if (!tombol) return;

            var input = document.getElementById(tombol.dataset.togglePassword);
            var tampilkan = input.type === 'password';

            input.type = tampilkan ? 'text' : 'password';
            tombol.querySelector('[data-icon="show"]').classList.toggle('hidden', tampilkan);
            tombol.querySelector('[data-icon="hide"]').classList.toggle('hidden', !tampilkan);

            var label = tampilkan ? 'Sembunyikan password' : 'Tampilkan password';
            tombol.setAttribute('aria-label', label);
            tombol.setAttribute('title', label);
        });
    </script>
@endonce
