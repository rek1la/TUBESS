<?php

namespace Tests\Feature;

use App\Models\DailyMenu;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class KelolaPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $staf;
    private User $owner;
    private User $pelanggan;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->staf = User::where('role', 'staf')->first();
        $this->owner = User::where('role', 'owner')->first();
        $this->pelanggan = User::where('phone', '081300000001')->first();
    }

    // Pelanggan memesan lewat alur sungguhan, lalu dikembalikan pesanannya
    private function pesanBaru(bool $jauh = false, string $bayar = 'cash'): Order
    {
        $menu = DailyMenu::with('menu')->whereDate('date', Carbon::today())->first()->menu;
        $this->actingAs($this->pelanggan)->post('/pelanggan/pesan', ['menu_id' => $menu->id, 'qty' => 2, 'spice_request' => 'pedas banget']);
        $this->post('/pelanggan/checkout', [
            'pickup_method' => 'kurir_kedai', 'address' => 'Jl. Contoh 1',
            'latitude' => -6.2297, 'longitude' => $jauh ? 106.8840 : 106.8300,
            'payment_method_id' => PaymentMethod::where('type', $bayar)->value('id'),
        ])->assertSessionHasNoErrors();

        return Order::latest('id')->first();
    }

    public function test_halaman_bisa_dibuka_staf_dan_owner_tapi_tidak_pelanggan(): void
    {
        $order = Order::first();
        foreach ([$this->staf, $this->owner] as $user) {
            $this->actingAs($user)->get('/kelola/pesanan')->assertOk()->assertSee('Pesanan');
            $this->get("/kelola/pesanan/{$order->id}")->assertOk()->assertSee($order->code);
            $this->get('/kelola/antar')->assertOk()->assertSee('Antar hari ini');
        }
        $this->actingAs($this->pelanggan)->get('/kelola/pesanan')->assertForbidden();
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'selesai'])->assertForbidden();
    }

    public function test_alur_lengkap_pesanan_antar_jauh(): void
    {
        $order = $this->pesanBaru(jauh: true, bayar: 'transfer');
        $this->assertNull($order->shipping_fee);
        $this->actingAs($this->staf);

        // Muncul di daftar dengan tanda ongkir belum diisi
        $this->get('/kelola/pesanan')->assertSee($order->code)->assertSee('ongkir belum diisi');

        // Belum boleh konfirmasi / lunas sebelum ongkir diisi
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'dikonfirmasi'])->assertSessionHas('error');
        $this->patch("/kelola/pesanan/{$order->id}/pembayaran", ['payment_status' => 'lunas'])->assertSessionHas('error');
        $this->assertSame('menunggu', $order->fresh()->status);

        // Isi ongkir → total ikut naik
        $subtotal = $order->total;
        $this->patch("/kelola/pesanan/{$order->id}/ongkir", ['shipping_fee' => 18000])->assertSessionHas('status');
        $this->assertSame($subtotal + 18000, $order->fresh()->total);

        // Pelanggan sekarang bisa lihat total final
        $this->actingAs($this->pelanggan)->get("/pelanggan/pesanan/{$order->id}")->assertSee('Rp 18.000');
        $this->actingAs($this->staf);

        // Jalankan status satu per satu
        foreach (['dikonfirmasi', 'diproses', 'diantar', 'selesai'] as $status) {
            $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => $status])->assertSessionHas('status');
            $this->assertSame($status, $order->fresh()->status);
        }

        $this->patch("/kelola/pesanan/{$order->id}/pembayaran", ['payment_status' => 'lunas']);
        $this->assertSame('lunas', $order->fresh()->payment_status);
    }

    public function test_status_tidak_boleh_loncat_atau_salah_cara_ambil(): void
    {
        $order = $this->pesanBaru();
        $this->actingAs($this->staf);
        // langsung selesai dari menunggu → ditolak
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'selesai'])
            ->assertSessionHasErrors(['status' => 'Status itu tidak bisa dipilih dari status sekarang.']);
        // pesanan antar tidak bisa "siap diambil"
        $order->update(['status' => 'diproses']);
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'siap_diambil'])->assertSessionHasErrors('status');
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'diantar'])->assertSessionHasNoErrors();
    }

    public function test_batal_wajib_alasan(): void
    {
        $order = $this->pesanBaru();
        $this->actingAs($this->owner);
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'dibatalkan'])
            ->assertSessionHasErrors(['cancel_reason' => 'Tulis alasan pembatalan.']);
        $this->patch("/kelola/pesanan/{$order->id}/status", ['status' => 'dibatalkan', 'cancel_reason' => 'Menu habis']);
        $order->refresh();
        $this->assertSame('dibatalkan', $order->status);
        $this->assertSame('Menu habis', $order->cancel_reason);
        $this->patch("/kelola/pesanan/{$order->id}/pembayaran", ['payment_status' => 'lunas'])->assertSessionHas('error');

        $this->actingAs($this->pelanggan)->get("/pelanggan/pesanan/{$order->id}")->assertSee('Menu habis');
    }

    public function test_validasi_ongkir(): void
    {
        $order = $this->pesanBaru(jauh: true);
        $this->actingAs($this->staf)->patch("/kelola/pesanan/{$order->id}/ongkir", ['shipping_fee' => 'lima ribu'])
            ->assertSessionHasErrors(['shipping_fee' => 'Ongkir harus angka tanpa titik/koma. Contoh: 15000']);
        $this->patch("/kelola/pesanan/{$order->id}/ongkir", ['shipping_fee' => -1])->assertSessionHasErrors('shipping_fee');
    }

    public function test_filter_dan_antar_hari_ini(): void
    {
        $dekat = $this->pesanBaru();
        $this->actingAs($this->staf);
        $this->get('/kelola/pesanan?cari=' . $dekat->code)->assertSee($dekat->code);
        $this->get('/kelola/pesanan?cari=' . $this->pelanggan->phone)->assertSee($dekat->code);
        $this->get('/kelola/pesanan?status=selesai')->assertDontSee($dekat->code);
        $this->get('/kelola/pesanan?ambil=pickup')->assertDontSee($dekat->code);
        $this->get('/kelola/pesanan?tanggal=' . Carbon::tomorrow()->toDateString())->assertDontSee($dekat->code);
        $this->get('/kelola/pesanan?tanggal=semua&status=aktif')->assertSee($dekat->code);
        $this->get('/kelola/pesanan?tanggal=ngawur')->assertOk();

        $this->get('/kelola/antar')->assertSee($dekat->code)->assertSee('Rute di Maps');
        $this->patch("/kelola/pesanan/{$dekat->id}/status", ['status' => 'dibatalkan', 'cancel_reason' => 'tes']);
        $this->assertSame('dibatalkan', $dekat->fresh()->status);
        $this->get('/kelola/antar'); // halaman pertama masih memuat pesan hijau berisi kode pesanan
        $this->get('/kelola/antar')->assertDontSee($dekat->code);
    }
}
