<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Services\Keranjang;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KeranjangController extends Controller
{
    public function index(Keranjang $keranjang): View
    {
        $items = $keranjang->items();

        return view('pelanggan.pesan.keranjang', [
            'jenis' => 'harian',
            'items' => $items,
            'subtotal' => $items->sum('subtotal'),
        ]);
    }

    public function update(Request $request, Keranjang $keranjang, string $kunci): RedirectResponse
    {
        $data = $request->validate(['qty' => ['required', 'integer', 'min:1', 'max:999']], [
            'qty.min' => 'Jumlah minimal 1. Pakai tombol Hapus untuk membuang menu.',
        ]);
        $keranjang->ubahJumlah($kunci, (int) $data['qty']);

        return back()->with('status', 'Jumlah diperbarui.');
    }

    public function destroy(Keranjang $keranjang, string $kunci): RedirectResponse
    {
        $keranjang->hapus($kunci);

        return back()->with('status', 'Menu dihapus dari keranjang.');
    }
}
