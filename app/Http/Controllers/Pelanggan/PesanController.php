<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DailyMenu;
use App\Services\Keranjang;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PesanController extends Controller
{
    // Halaman menu hari ini untuk dipesan
    public function index(Keranjang $keranjang): View
    {
        $menus = DailyMenu::with('menu.category')
            ->whereDate('date', Carbon::today())
            ->get()
            ->pluck('menu')
            ->filter(fn ($menu) => $menu->is_active)
            ->sortBy('name')
            ->groupBy(fn ($menu) => $menu->category->name)
            ->sortKeys();

        return view('pelanggan.pesan.index', [
            'jenis' => 'harian',
            'menusPerKategori' => $menus,
            'ditutup' => Pengaturan::pesanHarianDitutup(),
            'jamBatas' => Pengaturan::jamBatasPesan(),
            'jumlahDiKeranjang' => $keranjang->jumlahItem(),
            'nomorWa' => Pengaturan::nomorWhatsapp(),
        ]);
    }

    // Masukkan menu ke keranjang
    public function tambah(Request $request, Keranjang $keranjang): RedirectResponse
    {
        if (Pengaturan::pesanHarianDitutup()) {
            return back()->with('error', 'Pesanan hari ini sudah ditutup (batas jam ' . Pengaturan::jamBatasPesan() . '). Silakan buat pre-order.');
        }

        $menuHariIni = DailyMenu::whereDate('date', Carbon::today())->pluck('menu_id')->all();

        $data = $request->validate([
            'menu_id' => ['required', 'integer', Rule::in($menuHariIni), Rule::exists('menus', 'id')->where('is_active', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:999'],
            'spice_request' => ['nullable', 'string', 'max:50'],
            'sambal_separate' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'menu_id.in' => 'Menu ini tidak tersedia hari ini.',
            'menu_id.exists' => 'Menu ini tidak tersedia hari ini.',
            'qty.required' => 'Isi jumlah porsi.',
            'qty.min' => 'Jumlah minimal 1 porsi.',
            'qty.max' => 'Jumlah terlalu banyak untuk sekali pesan.',
            'spice_request.max' => 'Request pedas maksimal 50 karakter.',
            'note.max' => 'Catatan maksimal 150 karakter.',
        ]);

        $keranjang->tambah(
            (int) $data['menu_id'],
            (int) $data['qty'],
            filled($data['spice_request'] ?? null) ? trim($data['spice_request']) : null,
            (bool) ($data['sambal_separate'] ?? false),
            filled($data['note'] ?? null) ? trim($data['note']) : null,
        );

        return back()->with('status', 'Ditambahkan ke keranjang.');
    }
}
