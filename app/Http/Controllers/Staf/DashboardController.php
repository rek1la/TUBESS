<?php

namespace App\Http\Controllers\Staf;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $hariIni = Carbon::today();
        $belumSelesai = ['menunggu', 'dikonfirmasi', 'diproses', 'siap_diambil', 'diantar'];

        // Jumlah pesanan hari ini per status
        $jumlah = Order::whereDate('delivery_date', $hariIni)
            ->selectRaw('status, COUNT(*) as jumlah')
            ->groupBy('status')
            ->pluck('jumlah', 'status');

        $ringkasan = [
            'menunggu' => (int) ($jumlah['menunggu'] ?? 0),
            'dikerjakan' => (int) (($jumlah['dikonfirmasi'] ?? 0) + ($jumlah['diproses'] ?? 0)),
            'siap' => (int) (($jumlah['siap_diambil'] ?? 0) + ($jumlah['diantar'] ?? 0)),
            'selesai' => (int) ($jumlah['selesai'] ?? 0),
        ];

        // Pesanan antar > 3 km yang ongkirnya harus dicek dulu (semua tanggal)
        $perluCekOngkir = Order::where('status', 'menunggu')
            ->where('pickup_method', 'kurir_kedai')
            ->whereNull('shipping_fee')
            ->with('user')
            ->orderBy('delivery_date')
            ->get();

        // Pesanan hari ini yang belum selesai, urut dari yang paling awal di alur
        $pesananHariIni = Order::whereDate('delivery_date', $hariIni)
            ->whereIn('status', $belumSelesai)
            ->with(['user', 'items.menu'])
            ->get()
            ->sortBy(fn ($o) => array_search($o->status, $belumSelesai))
            ->values();

        // Daftar antar Iqbal hari ini, urut dari yang terdekat
        $antarHariIni = Order::whereDate('delivery_date', $hariIni)
            ->where('pickup_method', 'kurir_kedai')
            ->whereIn('status', $belumSelesai)
            ->with('user')
            ->orderBy('distance_km')
            ->get();

        return view('staf.dashboard', compact(
            'hariIni', 'ringkasan', 'perluCekOngkir', 'pesananHariIni', 'antarHariIni',
        ));
    }
}
