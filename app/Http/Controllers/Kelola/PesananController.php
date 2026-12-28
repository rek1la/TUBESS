<?php

namespace App\Http\Controllers\Kelola;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Halaman kelola pesanan, dipakai bersama oleh staf dan owner.
 */
class PesananController extends Controller
{
    public function index(Request $request): View
    {
        // Tanggal kirim: default hari ini. Kosongkan (?tanggal=semua) untuk semua tanggal.
        $tanggal = $request->has('tanggal') ? ($request->query('tanggal') ?: 'semua') : Carbon::today()->toDateString();
        if ($tanggal !== 'semua' && ! preg_match('/^\d{4}-\d{2}-\d{2}$/', $tanggal)) {
            $tanggal = Carbon::today()->toDateString();
        }

        $orders = Order::with('user', 'paymentMethod')
            ->withSum('items', 'qty')
            ->when($tanggal !== 'semua', fn ($q) => $q->whereDate('delivery_date', $tanggal))
            ->when($request->filled('status'), function ($q) use ($request) {
                $request->query('status') === 'aktif'
                    ? $q->whereNotIn('status', ['selesai', 'dibatalkan'])
                    : $q->where('status', $request->query('status'));
            })
            ->when($request->filled('tipe'), fn ($q) => $q->where('type', $request->query('tipe')))
            ->when($request->filled('ambil'), fn ($q) => $q->where('pickup_method', $request->query('ambil')))
            ->when($request->filled('bayar'), fn ($q) => $q->where('payment_status', $request->query('bayar')))
            ->when($request->filled('cari'), function ($q) use ($request) {
                $kata = '%' . $request->query('cari') . '%';
                $q->where(fn ($q) => $q->where('code', 'like', $kata)
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', $kata)->orWhere('phone', 'like', $kata)));
            })
            ->orderByRaw("CASE status WHEN 'menunggu' THEN 0 WHEN 'dikonfirmasi' THEN 1 WHEN 'diproses' THEN 2 WHEN 'siap_diambil' THEN 3 WHEN 'diantar' THEN 4 ELSE 5 END")
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->paginate(15)
            ->withQueryString();

        return view('kelola.pesanan.index', compact('orders', 'tanggal'));
    }

    public function show(Order $order): View
    {
        $order->load('user', 'paymentMethod', 'items.menu');

        return view('kelola.pesanan.show', compact('order'));
    }

    // Isi / ubah ongkir (hasil cek tarif ojol)
    public function ongkir(Request $request, Order $order): RedirectResponse
    {
        if ($order->pickup_method !== 'kurir_kedai' || $order->sudahBerakhir()) {
            return back()->with('error', 'Ongkir hanya bisa diisi untuk pesanan antar yang masih berjalan.');
        }

        $data = $request->validate([
            'shipping_fee' => ['required', 'integer', 'min:0', 'max:500000'],
        ], [
            'shipping_fee.required' => 'Isi ongkir sesuai tarif ojol.',
            'shipping_fee.integer' => 'Ongkir harus angka tanpa titik/koma. Contoh: 15000',
            'shipping_fee.min' => 'Ongkir tidak boleh minus.',
            'shipping_fee.max' => 'Ongkir terlalu besar. Cek lagi.',
        ]);

        $subtotal = (int) $order->items()->sum('subtotal');
        $order->update([
            'shipping_fee' => (int) $data['shipping_fee'],
            'total' => $subtotal + (int) $data['shipping_fee'],
        ]);

        return back()->with('status', 'Ongkir Rp ' . number_format($data['shipping_fee'], 0, ',', '.') . ' disimpan. Total sekarang Rp ' . number_format($order->total, 0, ',', '.') . '.');
    }

    // Pindah ke status berikutnya
    public function status(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in($order->statusBerikutnya())],
            'cancel_reason' => ['required_if:status,dibatalkan', 'nullable', 'string', 'max:200'],
        ], [
            'status.required' => 'Pilih status baru.',
            'status.in' => 'Status itu tidak bisa dipilih dari status sekarang.',
            'cancel_reason.required_if' => 'Tulis alasan pembatalan.',
        ]);

        if ($data['status'] === 'dikonfirmasi' && $order->ongkirBelumDicek()) {
            return back()->with('error', 'Isi ongkir dulu sebelum mengonfirmasi pesanan ini.');
        }

        $order->update([
            'status' => $data['status'],
            'cancel_reason' => $data['status'] === 'dibatalkan' ? $data['cancel_reason'] : $order->cancel_reason,
        ]);

        return back()->with('status', "Status {$order->code} sekarang: " . $order->statusLabel() . '.');
    }

    // Tandai lunas / batalkan tanda lunas
    public function pembayaran(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['payment_status' => ['required', Rule::in(['lunas', 'belum_bayar'])]]);

        if ($data['payment_status'] === 'lunas') {
            if ($order->status === 'dibatalkan') {
                return back()->with('error', 'Pesanan yang dibatalkan tidak bisa ditandai lunas.');
            }
            if ($order->ongkirBelumDicek()) {
                return back()->with('error', 'Isi ongkir dulu supaya totalnya pasti.');
            }
        }

        $order->update(['payment_status' => $data['payment_status']]);

        return back()->with('status', $data['payment_status'] === 'lunas'
            ? "Pesanan {$order->code} ditandai lunas."
            : "Tanda lunas {$order->code} dibatalkan.");
    }

    // Daftar antar kurir kedai hari ini, urut dari yang terdekat
    public function antar(): View
    {
        $orders = Order::with('user', 'items.menu', 'paymentMethod')
            ->whereDate('delivery_date', Carbon::today())
            ->where('pickup_method', 'kurir_kedai')
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->orderBy('distance_km')
            ->get();

        return view('kelola.pesanan.antar', compact('orders'));
    }
}
