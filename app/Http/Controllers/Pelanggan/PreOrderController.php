<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Services\KeranjangPreOrder;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PreOrderController extends Controller
{
    // Semua menu aktif di histori bisa dipesan untuk pre-order
    public function index(KeranjangPreOrder $keranjang): View
    {
        $menus = Menu::with('category')->where('is_active', true)->orderBy('name')->get()
            ->groupBy(fn ($menu) => $menu->category->name)
            ->sortKeys();

        return view('pelanggan.pesan.index', [
            'jenis' => 'preorder',
            'menusPerKategori' => $menus,
            'ditutup' => false,
            'jamBatas' => null,
            'jumlahDiKeranjang' => $keranjang->jumlahItem(),
            'nomorWa' => Pengaturan::nomorWhatsapp(),
        ]);
    }

    public function tambah(Request $request, KeranjangPreOrder $keranjang): RedirectResponse
    {
        $data = $request->validate([
            'menu_id' => ['required', 'integer', Rule::exists('menus', 'id')->where('is_active', true)],
            'qty' => ['required', 'integer', 'min:1', 'max:999'],
            'spice_request' => ['nullable', 'string', 'max:50'],
            'sambal_separate' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:150'],
        ], [
            'menu_id.exists' => 'Menu ini tidak tersedia.',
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

        return back()->with('status', 'Ditambahkan ke keranjang pre-order.');
    }

    public function keranjang(KeranjangPreOrder $keranjang): View
    {
        $items = $keranjang->items();

        return view('pelanggan.pesan.keranjang', [
            'jenis' => 'preorder',
            'items' => $items,
            'subtotal' => $items->sum('subtotal'),
        ]);
    }

    public function ubah(Request $request, KeranjangPreOrder $keranjang, string $kunci): RedirectResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:999']], [
            'qty.min' => 'Jumlah minimal 1. Pakai tombol Hapus untuk membuang menu.',
        ]);
        $keranjang->ubahJumlah($kunci, (int) $data['qty']);

        return back()->with('status', 'Jumlah diperbarui.');
    }

    public function hapus(KeranjangPreOrder $keranjang, string $kunci): RedirectResponse
    {
        $keranjang->hapus($kunci);

        return back()->with('status', 'Menu dihapus dari keranjang pre-order.');
    }
}
