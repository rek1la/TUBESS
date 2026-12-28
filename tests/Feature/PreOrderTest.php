<?php

namespace Tests\Feature;

use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PreOrderTest extends TestCase
{
    use RefreshDatabase;

    private User $pelanggan;
    private Menu $bukanMenuHariIni;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->pelanggan = User::where('phone', '081300000001')->first();
        $this->bukanMenuHariIni = Menu::whereNotIn('id', DailyMenu::whereDate('date', Carbon::today())->pluck('menu_id'))->first();
    }

    private function cash(): int
    {
        return PaymentMethod::where('type', 'cash')->value('id');
    }

    private function isi(int $qty): void
    {
        $this->actingAs($this->pelanggan)->post('/pelanggan/pre-order', ['menu_id' => $this->bukanMenuHariIni->id, 'qty' => $qty, 'spice_request' => 'sedang'])
            ->assertSessionHas('status');
    }

    public function test_semua_menu_histori_bisa_dipilih_dan_keranjang_terpisah(): void
    {
        $this->actingAs($this->pelanggan)->get('/pelanggan/pre-order')->assertOk()
            ->assertSee('Pre-order')->assertSee($this->bukanMenuHariIni->name);

        $this->isi(2);
        $this->assertSame(2, array_sum(array_column(session('keranjang_preorder')['items'], 'qty')));
        $this->assertNull(session('keranjang')); // keranjang harian tidak ikut terisi

        // Menu nonaktif tidak bisa dipesan
        $this->bukanMenuHariIni->update(['is_active' => false]);
        $this->post('/pelanggan/pre-order', ['menu_id' => $this->bukanMenuHariIni->id, 'qty' => 1])->assertSessionHasErrors('menu_id');
    }

    public function test_minimal_5_menu(): void
    {
        $this->isi(4);
        $this->get('/pelanggan/pre-order/keranjang')->assertSee('Tambah 1 porsi lagi');
        $this->get('/pelanggan/pre-order/checkout')->assertRedirect('/pelanggan/pre-order/keranjang');
        $this->post('/pelanggan/pre-order/checkout', ['delivery_date' => Carbon::today()->addDays(5)->toDateString(),
            'pickup_method' => 'pickup', 'payment_method_id' => $this->cash()])->assertRedirect('/pelanggan/pre-order/keranjang');
        $this->assertSame(0, Order::where('type', 'preorder')->where('user_id', $this->pelanggan->id)->whereDate('created_at', Carbon::today())->count());

        $kunci = array_key_first(session('keranjang_preorder')['items']);
        $this->patch("/pelanggan/pre-order/keranjang/{$kunci}", ['qty' => 5]);
        $this->get('/pelanggan/pre-order/checkout')->assertOk()->assertSee('Tanggal kirim')->assertSee('Buat pre-order');
    }

    public function test_tanggal_kirim_harus_h3_sampai_h14(): void
    {
        $this->isi(6);
        $data = ['pickup_method' => 'pickup', 'payment_method_id' => $this->cash()];

        $this->post('/pelanggan/pre-order/checkout', $data)->assertSessionHasErrors(['delivery_date' => 'Pilih tanggal kirim pre-order.']);
        $this->post('/pelanggan/pre-order/checkout', $data + ['delivery_date' => Carbon::today()->addDays(2)->toDateString()])
            ->assertSessionHasErrors(['delivery_date' => 'Pre-order minimal 3 hari sebelum tanggal kirim.']);
        $this->post('/pelanggan/pre-order/checkout', $data + ['delivery_date' => Carbon::today()->addDays(15)->toDateString()])
            ->assertSessionHasErrors(['delivery_date' => 'Pre-order paling lambat untuk 14 hari ke depan.']);

        $tanggal = Carbon::today()->addDays(14);
        $this->post('/pelanggan/pre-order/checkout', $data + ['delivery_date' => $tanggal->toDateString()])->assertSessionHasNoErrors();

        $order = Order::latest('id')->first();
        $this->assertSame('preorder', $order->type);
        $this->assertStringStartsWith('PO-', $order->code);
        $this->assertSame($tanggal->toDateString(), $order->delivery_date->toDateString());
        $this->assertSame(6, (int) $order->items()->sum('qty'));
        $this->assertSame('sedang', $order->items->first()->spice_request);
        $this->assertNull(session('keranjang_preorder'));

        // Muncul di sisi staf & di dashboard owner (pre-order 14 hari ke depan)
        $this->actingAs(User::where('role', 'staf')->first())->get('/kelola/pesanan?tanggal=semua&tipe=preorder')->assertSee($order->code);
        $this->actingAs(User::where('role', 'owner')->first())->get('/owner/dashboard')->assertSee($tanggal->translatedFormat('d M'));
    }

    public function test_pre_order_tidak_kena_jam_batas_harian(): void
    {
        DB::table('settings')->where('key', 'jam_batas_pesan')->update(['value' => '10:00']);
        Carbon::setTestNow(Carbon::today()->setTime(15, 0));
        $this->isi(5);
        $this->post('/pelanggan/pre-order/checkout', ['delivery_date' => Carbon::today()->addDays(3)->toDateString(),
            'pickup_method' => 'pickup', 'payment_method_id' => $this->cash()])->assertSessionHasNoErrors();
        $this->assertSame('preorder', Order::latest('id')->first()->type);
        Carbon::setTestNow();
    }

    public function test_checkout_harian_menolak_tanggal_kirim(): void
    {
        $menu = DailyMenu::with('menu')->whereDate('date', Carbon::today())->first()->menu;
        $this->actingAs($this->pelanggan)->post('/pelanggan/pesan', ['menu_id' => $menu->id, 'qty' => 1]);
        $this->post('/pelanggan/checkout', ['delivery_date' => Carbon::today()->addDays(5)->toDateString(),
            'pickup_method' => 'pickup', 'payment_method_id' => $this->cash()])->assertSessionHasErrors('delivery_date');
    }
}
