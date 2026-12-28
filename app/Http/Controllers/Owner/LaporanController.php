<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Laporan penjualan untuk owner.
 * Omzet = total pesanan yang sudah LUNAS dan tidak dibatalkan, dihitung dari tanggal kirim.
 */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        return view('owner.laporan.index', $this->dataLaporan($request));
    }

    // Halaman A4 siap cetak / Save as PDF
    public function cetak(Request $request): View
    {
        return view('owner.laporan.cetak', $this->dataLaporan($request));
    }

    // Unduh CSV: satu baris per pesanan, bisa dibuka di Excel
    public function csv(Request $request): StreamedResponse
    {
        [$dari, $sampai] = $this->rentang($request);
        $namaFile = 'laporan-penjualan-' . $dari->format('Ymd') . '-' . $sampai->format('Ymd') . '.csv';

        $orders = $this->queryPesanan($dari, $sampai)
            ->with('user', 'paymentMethod')
            ->withSum('items', 'qty')
            ->orderBy('delivery_date')
            ->orderBy('id')
            ->get();

        return response()->streamDownload(function () use ($orders) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // supaya huruf & simbol tampil benar di Excel

            // Pemisah titik koma (;) karena Excel berbahasa Indonesia memakai koma untuk desimal
            fputcsv($out, ['Kode', 'Tanggal kirim', 'Tipe', 'Pelanggan', 'No. telepon', 'Cara ambil', 'Porsi',
                'Ongkir', 'Total', 'Metode bayar', 'Status bayar', 'Status pesanan'], ';');

            foreach ($orders as $order) {
                fputcsv($out, [
                    $order->code,
                    $order->delivery_date->format('Y-m-d'),
                    $order->type === 'preorder' ? 'Pre-order' : 'Harian',
                    $order->user->name,
                    $order->user->phone,
                    Order::CARA_AMBIL[$order->pickup_method],
                    (int) $order->items_sum_qty,
                    $order->shipping_fee ?? '',
                    $order->total,
                    $order->paymentMethod->name,
                    $order->payment_status === 'lunas' ? 'Lunas' : 'Belum lunas',
                    $order->statusLabel(),
                ], ';');
            }
            fclose($out);
        }, $namaFile, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    // ===== Hitungan laporan, dipakai halaman & cetak =====
    private function dataLaporan(Request $request): array
    {
        [$dari, $sampai] = $this->rentang($request);

        $semua = $this->queryPesanan($dari, $sampai);
        $aktif = (clone $semua)->where('status', '!=', 'dibatalkan');
        $lunas = (clone $aktif)->where('payment_status', 'lunas');

        $ringkasan = [
            'pesanan' => (clone $aktif)->count(),
            'porsi' => (int) OrderItem::whereIn('order_id', (clone $aktif)->select('id'))->sum('qty'),
            'omzet' => (int) (clone $lunas)->sum('total'),
            'belum_lunas' => (int) (clone $aktif)->where('payment_status', 'belum_bayar')->sum('total'),
            'jumlah_belum_lunas' => (clone $aktif)->where('payment_status', 'belum_bayar')->count(),
            'dibatalkan' => (clone $semua)->where('status', 'dibatalkan')->count(),
        ];
        $ringkasan['rata_rata'] = $ringkasan['pesanan'] ? intdiv($ringkasan['omzet'], max(1, (clone $lunas)->count())) : 0;

        // Per hari: semua tanggal dalam rentang tetap tampil, walau 0
        $perTanggal = (clone $aktif)
            ->selectRaw("DATE(delivery_date) as tgl, COUNT(*) as pesanan, SUM(CASE WHEN payment_status = 'lunas' THEN total ELSE 0 END) as omzet")
            ->groupBy('tgl')
            ->get()
            ->keyBy('tgl');
        $porsiPerTanggal = OrderItem::join('orders', 'orders.id', '=', 'order_items.order_id')
            ->whereIn('orders.id', (clone $aktif)->select('id'))
            ->selectRaw('DATE(orders.delivery_date) as tgl, SUM(order_items.qty) as porsi')
            ->groupBy('tgl')
            ->pluck('porsi', 'tgl');

        $perHari = collect();
        for ($hari = $dari->copy(); $hari->lte($sampai); $hari->addDay()) {
            $kunci = $hari->toDateString();
            $perHari->push([
                'tanggal' => $hari->copy(),
                'pesanan' => (int) ($perTanggal[$kunci]->pesanan ?? 0),
                'porsi' => (int) ($porsiPerTanggal[$kunci] ?? 0),
                'omzet' => (int) ($perTanggal[$kunci]->omzet ?? 0),
            ]);
        }

        // Per menu (porsi dari semua pesanan yang tidak dibatalkan)
        $perMenu = OrderItem::join('menus', 'menus.id', '=', 'order_items.menu_id')
            ->whereIn('order_items.order_id', (clone $aktif)->select('id'))
            ->selectRaw('menus.name, SUM(order_items.qty) as porsi, SUM(order_items.subtotal) as penjualan')
            ->groupBy('menus.id', 'menus.name')
            ->orderByDesc('porsi')
            ->get();

        // Per metode bayar (yang sudah lunas)
        $perMetode = (clone $lunas)
            ->join('payment_methods', 'payment_methods.id', '=', 'orders.payment_method_id')
            ->selectRaw('payment_methods.name, COUNT(*) as pesanan, SUM(orders.total) as omzet')
            ->groupBy('payment_methods.id', 'payment_methods.name')
            ->orderByDesc('omzet')
            ->get();

        return compact('dari', 'sampai', 'ringkasan', 'perHari', 'perMenu', 'perMetode');
    }

    private function queryPesanan(Carbon $dari, Carbon $sampai)
    {
        return Order::query()
            ->whereDate('delivery_date', '>=', $dari->toDateString())
            ->whereDate('delivery_date', '<=', $sampai->toDateString());
    }

    // Rentang dari ?dari=...&sampai=... (default: awal bulan ini s.d. hari ini), maksimal 366 hari
    private function rentang(Request $request): array
    {
        $baca = function (?string $nilai, Carbon $default): Carbon {
            try {
                return $nilai ? Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay() : $default;
            } catch (\Throwable) {
                return $default;
            }
        };

        $dari = $baca($request->query('dari'), Carbon::today()->startOfMonth());
        $sampai = $baca($request->query('sampai'), Carbon::today());

        if ($dari->gt($sampai)) {
            [$dari, $sampai] = [$sampai, $dari];
        }
        if ($dari->diffInDays($sampai) > 366) {
            $dari = $sampai->copy()->subDays(366);
        }

        return [$dari, $sampai];
    }
}
