<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        mt_srand(42); // supaya data demo selalu sama setiap di-seed

        // ===== Akun demo =====
        User::create([
            'name' => 'Owner Kedai', 'email' => 'owner@kedai.test', 'phone' => '081200000001',
            'role' => 'owner', 'password' => 'password',
        ]);
        User::create([
            'name' => 'Iqbal', 'email' => 'iqbal@kedai.test', 'phone' => '081200000002',
            'role' => 'staf', 'password' => 'password',
        ]);

        $namaPelanggan = ['Rina', 'Dimas', 'Sari', 'Budi', 'Ayu', 'Fajar', 'Lestari', 'Yoga', 'Nadia', 'Hendra'];
        $pelanggan = collect($namaPelanggan)->map(fn ($nama, $i) => User::create([
            'name' => $nama,
            'phone' => '0813' . str_pad((string) ($i + 1), 8, '0', STR_PAD_LEFT),
            'role' => 'pelanggan',
            'password' => 'password',
        ]));

        // ===== Kategori & histori menu =====
        $daftarMenu = [
            'Makanan Berat' => [['Nasi Ayam Geprek', 18000], ['Nasi Ayam Bakar', 22000], ['Nasi Rendang', 25000], ['Nasi Cumi Hitam', 24000], ['Nasi Telur Balado', 15000]],
            'Lauk'          => [['Ayam Goreng', 12000], ['Tempe Orek', 6000], ['Sayur Lodeh', 8000]],
            'Camilan'       => [['Risoles Mayo', 5000], ['Pisang Goreng', 4000]],
            'Minuman'       => [['Es Teh Manis', 5000], ['Es Jeruk', 7000]],
        ];

        $menus = collect();
        foreach ($daftarMenu as $kategori => $items) {
            $cat = Category::create(['name' => $kategori]);
            foreach ($items as [$nama, $harga]) {
                $menus->push(Menu::create(['category_id' => $cat->id, 'name' => $nama, 'price' => $harga]));
            }
        }

        // ===== Metode pembayaran =====
        $bayar = collect([
            PaymentMethod::create(['type' => 'cash', 'name' => 'Cash']),
            PaymentMethod::create(['type' => 'transfer', 'name' => 'Transfer BCA', 'account_number' => '1234567890']),
            PaymentMethod::create(['type' => 'qris', 'name' => 'QRIS']),
        ]);

        // ===== Pengaturan toko =====
        DB::table('settings')->insert([
            ['key' => 'nama_toko', 'value' => 'Dapur Mama Iqbal'],
            ['key' => 'whatsapp', 'value' => '6281200000001'],
            ['key' => 'jam_batas_pesan', 'value' => ''], // isi mis. '10:00' kalau pesanan harian ditutup jam 10
            ['key' => 'lokasi_kedai', 'value' => '-6.2297,106.8295'],
            ['key' => 'batas_antar_gratis_km', 'value' => '3'],
        ]);

        // ===== Pesanan: 20 hari ke belakang sampai 14 hari ke depan =====
        $hariIni = Carbon::today();
        $nomor = 0;

        for ($selisih = -20; $selisih <= 14; $selisih++) {
            $tanggal = $hariIni->copy()->addDays($selisih);

            // Menu harian hanya sampai hari ini
            if ($selisih <= 0) {
                foreach ($menus->random(7) as $m) {
                    DailyMenu::create(['menu_id' => $m->id, 'date' => $tanggal]);
                }
            }

            $jumlahHarian = $selisih <= 0 ? mt_rand(4, 9) : 0;
            $jumlahPreOrder = $selisih >= 3 ? mt_rand(0, 2) : ($selisih < 0 ? mt_rand(0, 1) : 0);

            foreach (array_merge(array_fill(0, $jumlahHarian, 'harian'), array_fill(0, $jumlahPreOrder, 'preorder')) as $tipe) {
                $nomor++;
                $this->buatPesanan($tipe, $tanggal, $selisih, $nomor, $pelanggan->random(), $menus, $bayar);
            }
        }
    }

    private function buatPesanan(string $tipe, Carbon $tanggal, int $selisih, int $nomor, User $user, $menus, $bayar): void
    {
        $caraAmbil = ['pickup', 'kurir_kedai', 'kurir_kedai', 'kurir_sendiri'][mt_rand(0, 3)];
        $jarak = $caraAmbil === 'kurir_kedai' ? mt_rand(5, 70) / 10 : null;

        // Status pesanan sesuai waktunya
        if ($selisih < 0) {
            $status = mt_rand(1, 10) === 1 ? 'dibatalkan' : 'selesai';
        } elseif ($selisih === 0) {
            $status = ['menunggu', 'dikonfirmasi', 'diproses', 'diproses', 'siap_diambil', 'diantar', 'selesai'][mt_rand(0, 6)];
        } else {
            $status = mt_rand(0, 1) ? 'menunggu' : 'dikonfirmasi';
        }

        // "Diantar" hanya untuk kurir kedai, "Siap diambil" untuk yang lain
        if (in_array($status, ['siap_diambil', 'diantar'])) {
            $status = $caraAmbil === 'kurir_kedai' ? 'diantar' : 'siap_diambil';
        }

        // Ongkir: gratis <= 3 km, di atas itu diisi staf (null kalau belum dicek)
        $ongkir = 0;
        if ($jarak !== null && $jarak > Order::BATAS_ANTAR_GRATIS_KM) {
            $ongkir = $status === 'menunggu' ? null : mt_rand(12, 28) * 1000;
        }

        $metode = $bayar->random();
        $lunas = match (true) {
            $status === 'selesai' => mt_rand(1, 8) !== 1,
            $status === 'dibatalkan' => false,
            $metode->type === 'cash' => false,
            default => (bool) mt_rand(0, 1),
        };

        $order = Order::create([
            'code' => 'ORD-' . $tanggal->format('Ymd') . '-' . str_pad((string) $nomor, 3, '0', STR_PAD_LEFT),
            'user_id' => $user->id,
            'type' => $tipe,
            'delivery_date' => $tanggal,
            'pickup_method' => $caraAmbil,
            'address' => $caraAmbil === 'kurir_kedai' ? 'Jl. Contoh No. ' . mt_rand(1, 99) . ', Jakarta Selatan' : null,
            // Titik pelanggan dibuat kira-kira sejauh $jarak km dari titik kedai
            'latitude' => $jarak ? -6.2297 + $jarak / 111 * 0.7 : null,
            'longitude' => $jarak ? 106.8295 + $jarak / 111 * 0.7 : null,
            'distance_km' => $jarak,
            'shipping_fee' => $ongkir,
            'payment_method_id' => $metode->id,
            'payment_status' => $lunas ? 'lunas' : 'belum_bayar',
            'status' => $status,
            'cancel_reason' => $status === 'dibatalkan' ? 'Dibatalkan pelanggan' : null,
        ]);

        // Item pesanan; pre-order minimal 5 menu (total jumlah item)
        $totalItem = 0;
        $subtotal = 0;
        $pilihan = $menus->random(mt_rand(1, 3))->values();
        foreach ($pilihan as $i => $menu) {
            $qty = $tipe === 'preorder' ? mt_rand(3, 15) : mt_rand(1, 3);
            if ($tipe === 'preorder' && $i === $pilihan->count() - 1 && $totalItem + $qty < 5) {
                $qty = 5 - $totalItem;
            }
            $totalItem += $qty;
            $subtotal += $qty * $menu->price;

            $order->items()->create([
                'menu_id' => $menu->id,
                'qty' => $qty,
                'price' => $menu->price,
                'subtotal' => $qty * $menu->price,
                'spice_request' => ['tidak pedas', 'pedas sedang', 'pedas banget', null][mt_rand(0, 3)],
                'sambal_separate' => (bool) mt_rand(0, 1),
            ]);
        }

        $order->update(['total' => $subtotal + ($ongkir ?? 0)]);
    }
}
