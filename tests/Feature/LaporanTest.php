<?php

namespace Tests\Feature;

use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LaporanTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->owner = User::where('role', 'owner')->first();

        // Data terkendali di tanggal yang jauh dari data demo
        $pelanggan = User::where('role', 'pelanggan')->first();
        $menuA = Menu::where('name', 'Nasi Rendang')->first();   // 25.000
        $menuB = Menu::where('name', 'Es Teh Manis')->first();   // 5.000
        $cash = PaymentMethod::where('type', 'cash')->first();
        $qris = PaymentMethod::where('type', 'qris')->first();

        $buat = function (string $tgl, array $items, string $bayar, string $status, $metode, int $ongkir = 0) use ($pelanggan) {
            $subtotal = collect($items)->sum(fn ($i) => $i[0]->price * $i[1]);
            $order = Order::create([
                'code' => 'TES-' . uniqid(), 'user_id' => $pelanggan->id, 'type' => 'harian', 'delivery_date' => $tgl,
                'pickup_method' => 'pickup', 'shipping_fee' => $ongkir, 'total' => $subtotal + $ongkir,
                'payment_method_id' => $metode->id, 'payment_status' => $bayar, 'status' => $status,
            ]);
            foreach ($items as [$menu, $qty]) {
                $order->items()->create(['menu_id' => $menu->id, 'qty' => $qty, 'price' => $menu->price, 'subtotal' => $menu->price * $qty]);
            }
        };

        $buat('2025-01-10', [[$menuA, 2], [$menuB, 2]], 'lunas', 'selesai', $cash);        // 60.000 lunas
        $buat('2025-01-10', [[$menuA, 1]], 'belum_bayar', 'selesai', $cash);              // 25.000 belum lunas
        $buat('2025-01-12', [[$menuB, 4]], 'lunas', 'selesai', $qris, 10000);             // 30.000 lunas (ongkir 10rb)
        $buat('2025-01-12', [[$menuA, 10]], 'belum_bayar', 'dibatalkan', $cash);          // tidak dihitung
    }

    private function url(string $jalur = ''): string
    {
        return "/owner/laporan{$jalur}?dari=2025-01-10&sampai=2025-01-12";
    }

    public function test_angka_ringkasan_benar(): void
    {
        $r = $this->actingAs($this->owner)->get($this->url())->assertOk();
        $data = $r->viewData('ringkasan');

        $this->assertSame(90000, $data['omzet']);        // 60.000 + 30.000
        $this->assertSame(3, $data['pesanan']);           // yang dibatalkan tidak dihitung
        $this->assertSame(9, $data['porsi']);             // 2+2+1+4
        $this->assertSame(25000, $data['belum_lunas']);
        $this->assertSame(1, $data['dibatalkan']);

        $perHari = $r->viewData('perHari');
        $this->assertCount(3, $perHari);                  // 10, 11 (kosong), 12
        $this->assertSame(0, $perHari[1]['pesanan']);
        $this->assertSame(30000, $perHari[2]['omzet']);

        $perMenu = $r->viewData('perMenu')->keyBy('name');
        $this->assertSame(6, (int) $perMenu['Es Teh Manis']->porsi);
        $this->assertSame(3, (int) $perMenu['Nasi Rendang']->porsi);

        $r->assertSee('Rp 90.000')->assertSee('Unduh CSV');
    }

    public function test_unduh_csv(): void
    {
        $r = $this->actingAs($this->owner)->get($this->url('/csv'));
        $r->assertOk()->assertDownload('laporan-penjualan-20250110-20250112.csv');
        $isi = $r->streamedContent();

        $this->assertStringStartsWith("\xEF\xBB\xBF", $isi);
        $baris = array_values(array_filter(explode("\n", trim(substr($isi, 3)))));
        $this->assertCount(5, $baris);                    // judul + 4 pesanan (termasuk yang dibatalkan, dengan statusnya)
        $this->assertStringContainsString('Kode;"Tanggal kirim"', $baris[0]);
        $this->assertStringContainsString('Dibatalkan', $isi);
        $this->assertStringContainsString('2025-01-12', $isi);
    }

    public function test_halaman_cetak(): void
    {
        $this->actingAs($this->owner)->get($this->url('/cetak'))->assertOk()
            ->assertSee('Simpan sebagai PDF')->assertSee('Rp 90.000')->assertSee('10 Januari 2025');
    }

    public function test_hanya_owner_dan_tanggal_ngawur_aman(): void
    {
        $this->actingAs(User::where('role', 'staf')->first())->get('/owner/laporan')->assertForbidden();
        $this->actingAs($this->owner)->get('/owner/laporan?dari=abc&sampai=xyz')->assertOk();
        // dari > sampai ditukar otomatis
        $r = $this->get('/owner/laporan?dari=2025-01-12&sampai=2025-01-10')->assertOk();
        $this->assertSame('2025-01-10', $r->viewData('dari')->toDateString());
    }
}
