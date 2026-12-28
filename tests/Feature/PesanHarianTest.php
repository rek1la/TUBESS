<?php

namespace Tests\Feature;

use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PesanHarianTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;
    private Menu $menu;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        Storage::fake('public');
        $this->pelanggan = User::where('phone', '081300000001')->first();
        $this->menu = DailyMenu::with('menu')->whereDate('date', Carbon::today())->first()->menu;
    }

    private function bayar(string $tipe): int
    {
        return PaymentMethod::where('type', $tipe)->value('id');
    }

    private function isiKeranjang(int $qty = 2): void
    {
        $this->actingAs($this->pelanggan)->post('/pelanggan/pesan', [
            'menu_id' => $this->menu->id, 'qty' => $qty, 'spice_request' => 'pedas banget', 'sambal_separate' => '1',
        ])->assertSessionHas('status');
    }

    public function test_halaman_menu_dan_tambah_ke_keranjang(): void
    {
        $this->actingAs($this->pelanggan)->get('/pelanggan/pesan')->assertOk()->assertSee($this->menu->name)->assertSee('Tambah ke keranjang');
        $this->isiKeranjang(2);
        $this->isiKeranjang(1); // request sama → digabung jadi 3
        $this->post('/pelanggan/pesan', ['menu_id' => $this->menu->id, 'qty' => 1]); // tanpa request → baris baru

        $this->get('/pelanggan/keranjang')->assertOk()
            ->assertSee('pedas banget')->assertSee('sambal dipisah')
            ->assertSee('Rp ' . number_format($this->menu->price * 4, 0, ',', '.'));
    }

    public function test_menu_yang_tidak_dijual_hari_ini_ditolak(): void
    {
        $bukanHariIni = Menu::whereNotIn('id', DailyMenu::whereDate('date', Carbon::today())->pluck('menu_id'))->first();
        $this->actingAs($this->pelanggan)->post('/pelanggan/pesan', ['menu_id' => $bukanHariIni->id, 'qty' => 1])
            ->assertSessionHasErrors(['menu_id' => 'Menu ini tidak tersedia hari ini.']);
        $this->post('/pelanggan/pesan', ['menu_id' => $this->menu->id, 'qty' => 0])->assertSessionHasErrors('qty');
    }

    public function test_ubah_dan_hapus_isi_keranjang(): void
    {
        $this->isiKeranjang(2);
        $kunci = array_key_first(session('keranjang')['items']);
        $this->patch("/pelanggan/keranjang/{$kunci}", ['qty' => 5]);
        $this->assertSame(5, session('keranjang')['items'][$kunci]['qty']);
        $this->delete("/pelanggan/keranjang/{$kunci}");
        $this->assertEmpty(session('keranjang')['items']);
        $this->get('/pelanggan/checkout')->assertRedirect('/pelanggan/pesan');
    }

    public function test_checkout_ambil_sendiri_cash(): void
    {
        $this->isiKeranjang(2);
        $this->get('/pelanggan/checkout')->assertOk()->assertSee('Buat pesanan');

        $r = $this->post('/pelanggan/checkout', ['pickup_method' => 'pickup', 'payment_method_id' => $this->bayar('cash')]);
        $order = Order::latest('id')->first();
        $r->assertRedirect("/pelanggan/pesanan/{$order->id}");

        $this->assertSame($this->pelanggan->id, $order->user_id);
        $this->assertSame('menunggu', $order->status);
        $this->assertSame('harian', $order->type);
        $this->assertSame(0, $order->shipping_fee);
        $this->assertSame($this->menu->price * 2, $order->total);
        $this->assertSame('pedas banget', $order->items->first()->spice_request);
        $this->assertTrue($order->items->first()->sambal_separate);
        $this->assertNull(session('keranjang'));

        $this->get("/pelanggan/pesanan/{$order->id}")->assertOk()->assertSee($order->code)->assertSee('Menunggu konfirmasi');
    }

    public function test_antar_dekat_gratis_dan_transfer_wajib_bukti(): void
    {
        $this->isiKeranjang(1);
        $dekat = ['pickup_method' => 'kurir_kedai', 'address' => 'Jl. Dekat 1', 'latitude' => -6.2300, 'longitude' => 106.8300,
            'payment_method_id' => $this->bayar('transfer')];

        $this->post('/pelanggan/checkout', $dekat)->assertSessionHasErrors(['payment_proof' => 'Upload bukti transfer dulu.']);

        $this->post('/pelanggan/checkout', $dekat + ['payment_proof' => UploadedFile::fake()->image('bukti.jpg')]);
        $order = Order::latest('id')->first();
        $this->assertSame(0, $order->shipping_fee);
        $this->assertLessThan(3, $order->distance_km);
        Storage::disk('public')->assertExists($order->payment_proof);
    }

    public function test_antar_jauh_ongkir_menunggu_lalu_upload_bukti_belakangan(): void
    {
        $this->isiKeranjang(1);
        // ± 6 km dari kedai, bayar QRIS tanpa bukti dulu → boleh
        $this->post('/pelanggan/checkout', ['pickup_method' => 'kurir_kedai', 'address' => 'Jl. Jauh 9',
            'latitude' => -6.2297, 'longitude' => 106.8840, 'payment_method_id' => $this->bayar('qris')])->assertSessionHasNoErrors();

        $order = Order::latest('id')->first();
        $this->assertNull($order->shipping_fee);
        $this->assertGreaterThan(3, $order->distance_km);
        $this->get("/pelanggan/pesanan/{$order->id}")->assertSee('menunggu dicek kedai');

        // Belum bisa upload sebelum ongkir dicek
        $this->post("/pelanggan/pesanan/{$order->id}/bukti", ['payment_proof' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('error');

        // Staf mengisi ongkir → pelanggan upload bukti
        $order->update(['shipping_fee' => 15000, 'total' => $order->total + 15000]);
        $this->post("/pelanggan/pesanan/{$order->id}/bukti", ['payment_proof' => UploadedFile::fake()->image('b.jpg')])->assertSessionHas('status');
        Storage::disk('public')->assertExists($order->fresh()->payment_proof);
    }

    public function test_validasi_alamat_dan_lokasi(): void
    {
        $this->isiKeranjang(1);
        $this->post('/pelanggan/checkout', ['pickup_method' => 'kurir_kedai', 'payment_method_id' => $this->bayar('cash')])
            ->assertSessionHasErrors([
                'address' => 'Alamat pengantaran wajib diisi.',
                'latitude' => 'Tentukan titik lokasi pengantaran dulu.',
            ]);
    }

    public function test_jam_batas_pesan(): void
    {
        DB::table('settings')->where('key', 'jam_batas_pesan')->update(['value' => '10:00']);
        Carbon::setTestNow(Carbon::today()->setTime(9, 0));
        $this->isiKeranjang(1);

        Carbon::setTestNow(Carbon::today()->setTime(10, 30));
        $this->get('/pelanggan/pesan')->assertSee('sudah ditutup');
        $this->post('/pelanggan/pesan', ['menu_id' => $this->menu->id, 'qty' => 1])->assertSessionHas('error');
        $this->post('/pelanggan/checkout', ['pickup_method' => 'pickup', 'payment_method_id' => $this->bayar('cash')])
            ->assertRedirect('/pelanggan/pesan');
        Carbon::setTestNow();
    }

    public function test_batal_dan_pesanan_orang_lain_tidak_bisa_dibuka(): void
    {
        $this->isiKeranjang(1);
        $this->post('/pelanggan/checkout', ['pickup_method' => 'pickup', 'payment_method_id' => $this->bayar('cash')]);
        $order = Order::latest('id')->first();

        $this->patch("/pelanggan/pesanan/{$order->id}/batal")->assertSessionHas('status');
        $this->assertSame('dibatalkan', $order->fresh()->status);

        $orangLain = Order::where('user_id', '!=', $this->pelanggan->id)->first();
        $this->get("/pelanggan/pesanan/{$orangLain->id}")->assertNotFound();
        $this->patch("/pelanggan/pesanan/{$orangLain->id}/batal")->assertNotFound();

        $this->get('/pelanggan/pesanan')->assertOk()->assertSee($order->code);
        $this->get('/pelanggan/pesanan?status=dibatalkan')->assertSee($order->code);
        $this->get('/pelanggan/pesanan?status=selesai')->assertDontSee($order->code);
    }
}
