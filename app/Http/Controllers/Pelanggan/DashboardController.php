<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DailyMenu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(): View
    {
        $hariIni = Carbon::today();
        $user = Auth::user();

        // Menu yang dipilih owner untuk hari ini
        $menuHariIni = DailyMenu::with('menu.category')
            ->whereDate('date', $hariIni)
            ->get()
            ->pluck('menu')
            ->filter(fn ($menu) => $menu->is_active)
            ->sortBy('category_id')
            ->values();

        // Pesanan milik pelanggan ini yang masih berjalan
        $pesananAktif = $user->orders()
            ->whereNotIn('status', ['selesai', 'dibatalkan'])
            ->with('items.menu')
            ->orderBy('delivery_date')
            ->get();

        // 5 pesanan terakhir yang sudah selesai / dibatalkan
        $riwayat = $user->orders()
            ->whereIn('status', ['selesai', 'dibatalkan'])
            ->withSum('items', 'qty')
            ->latest('delivery_date')
            ->limit(5)
            ->get();

        return view('pelanggan.dashboard', compact('hariIni', 'menuHariIni', 'pesananAktif', 'riwayat'));
    }
}
