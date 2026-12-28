<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class PesananController extends Controller
{
    // Daftar pesanan milik pelanggan yang login
    public function index(Request $request): View
    {
        $status = $request->query('status');

        $orders = $request->user()->orders()
            ->withSum('items', 'qty')
            ->when($status === 'berjalan', fn ($q) => $q->whereNotIn('status', ['selesai', 'dibatalkan']))
            ->when(in_array($status, ['selesai', 'dibatalkan']), fn ($q) => $q->where('status', $status))
            ->latest('delivery_date')
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        return view('pelanggan.pesanan.index', compact('orders', 'status'));
    }

    public function show(Request $request, Order $order): View
    {
        $this->pastikanMilikSendiri($request, $order);
        $order->load(['items.menu', 'paymentMethod']);

        return view('pelanggan.pesanan.show', compact('order'));
    }

    // Pelanggan hanya bisa membatalkan selama status masih "Menunggu konfirmasi"
    public function batal(Request $request, Order $order): RedirectResponse
    {
        $this->pastikanMilikSendiri($request, $order);

        if ($order->status !== 'menunggu') {
            return back()->with('error', 'Pesanan yang sudah dikonfirmasi tidak bisa dibatalkan. Hubungi kedai lewat WhatsApp.');
        }

        $order->update(['status' => 'dibatalkan', 'cancel_reason' => 'Dibatalkan pelanggan']);

        return back()->with('status', 'Pesanan ' . $order->code . ' dibatalkan.');
    }

    // Upload / ganti bukti bayar setelah pesanan dibuat (mis. setelah ongkir dicek)
    public function bukti(Request $request, Order $order): RedirectResponse
    {
        $this->pastikanMilikSendiri($request, $order);
        $order->load('paymentMethod');

        if ($order->paymentMethod->type === 'cash' || $order->payment_status === 'lunas' || $order->status === 'dibatalkan') {
            return back()->with('error', 'Pesanan ini tidak perlu upload bukti bayar.');
        }
        if ($order->shipping_fee === null) {
            return back()->with('error', 'Tunggu ongkir dicek dulu supaya totalnya pasti.');
        }

        $request->validate([
            'payment_proof' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'payment_proof.required' => 'Pilih file bukti bayar.',
            'payment_proof.image' => 'Bukti bayar harus berupa gambar.',
            'payment_proof.mimes' => 'Bukti bayar harus berformat JPG, PNG, atau WEBP.',
            'payment_proof.max' => 'Ukuran bukti bayar maksimal 2 MB.',
        ]);

        if ($order->payment_proof) {
            Storage::disk('public')->delete($order->payment_proof);
        }
        $order->update(['payment_proof' => $request->file('payment_proof')->store('bukti-bayar', 'public')]);

        return back()->with('status', 'Bukti bayar terkirim. Kedai akan mengeceknya.');
    }

    // Pesanan orang lain dianggap tidak ada (404), supaya tidak bisa diintip
    private function pastikanMilikSendiri(Request $request, Order $order): void
    {
        abort_unless($order->user_id === $request->user()->id, 404);
    }
}
