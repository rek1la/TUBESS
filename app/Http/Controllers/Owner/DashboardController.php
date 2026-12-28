<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $hariIni = Carbon::today();
        $kemarin = $hariIni->copy()->subDay();
        $awalBulan = $hariIni->copy()->startOfMonth()->toDateString();
        $akhirBulan = $hariIni->copy()->endOfMonth()->toDateString();

        // 1. Kartu ringkasan
        $pesananHariIni = Order::aktif()->whereDate('delivery_date', $hariIni)->count();
        $pesananKemarin = Order::aktif()->whereDate('delivery_date', $kemarin)->count();

        // Omzet = pesanan yang sudah lunas dan tidak dibatalkan
        $omzetHariIni = Order::aktif()->where('payment_status', 'lunas')
            ->whereDate('delivery_date', $hariIni)->sum('total');
        $omzetBulanIni = Order::aktif()->where('payment_status', 'lunas')
            ->whereDate('delivery_date', '>=', $awalBulan)->whereDate('delivery_date', '<=', $akhirBulan)->sum('total');

        $belumLunas = Order::aktif()->where('payment_status', 'belum_bayar')
            ->whereDate('delivery_date', '<=', $hariIni)
            ->with('user')
            ->orderBy('delivery_date')
            ->get();

        // 2. Pesanan antar > 3 km yang ongkirnya belum dicek staf
        $perluCekOngkir = Order::where('status', 'menunggu')
            ->where('pickup_method', 'kurir_kedai')
            ->whereNull('shipping_fee')
            ->with('user')
            ->orderBy('delivery_date')
            ->get();

        // 3. Jumlah pesanan hari ini per status
        $jumlahPerStatus = Order::whereDate('delivery_date', $hariIni)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $perStatus = collect(Order::STATUS)->map(fn ($label, $kode) => [
            'kode' => $kode,
            'label' => $label,
            'jumlah' => (int) ($jumlahPerStatus[$kode] ?? 0),
        ])->values();

        // 4. Omzet 7 hari terakhir (untuk grafik batang)
        $omzetPerTanggal = Order::aktif()->where('payment_status', 'lunas')
            ->whereDate('delivery_date', '>=', $hariIni->copy()->subDays(6)->toDateString())->whereDate('delivery_date', '<=', $hariIni->toDateString())
            ->selectRaw('DATE(delivery_date) as tanggal, SUM(total) as omzet')
            ->groupBy('tanggal')
            ->pluck('omzet', 'tanggal');

        $omzet7Hari = collect(range(6, 0))->map(function ($mundur) use ($hariIni, $omzetPerTanggal) {
            $tanggal = $hariIni->copy()->subDays($mundur);

            return [
                'tanggal' => $tanggal,
                'omzet' => (int) ($omzetPerTanggal[$tanggal->toDateString()] ?? 0),
            ];
        });

        // 5. Pre-order 14 hari ke depan
        $preOrder = Order::aktif()->where('type', 'preorder')
            ->whereDate('delivery_date', '>=', $hariIni->copy()->addDay()->toDateString())->whereDate('delivery_date', '<=', $hariIni->copy()->addDays(14)->toDateString())
            ->with('user')
            ->withSum('items', 'qty')
            ->orderBy('delivery_date')
            ->get();

        // 6. 5 menu terlaris bulan ini
        $menuTerlaris = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->where('orders.status', '!=', 'dibatalkan')
            ->whereDate('orders.delivery_date', '>=', $awalBulan)->whereDate('orders.delivery_date', '<=', $akhirBulan)
            ->selectRaw('menus.name, SUM(order_items.qty) as porsi, SUM(order_items.subtotal) as omzet')
            ->groupBy('menus.id', 'menus.name')
            ->orderByDesc('porsi')
            ->limit(5)
            ->get();

        return view('owner.dashboard', compact(
            'hariIni', 'pesananHariIni', 'pesananKemarin', 'omzetHariIni', 'omzetBulanIni',
            'belumLunas', 'perluCekOngkir', 'perStatus', 'omzet7Hari', 'preOrder', 'menuTerlaris',
        ));
    }
}
