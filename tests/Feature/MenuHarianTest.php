<?php

namespace Tests\Feature;

use App\Models\DailyMenu;
use App\Models\Menu;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class MenuHarianTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        $this->owner = User::where('role', 'owner')->first();
    }

    private function jumlahMenu(Carbon $tanggal): int
    {
        return DailyMenu::whereDate('date', $tanggal)->count();
    }

    public function test_halaman_tampil_dan_staf_ditolak(): void
    {
        $this->actingAs($this->owner)->get('/owner/menu-harian')
            ->assertOk()->assertSee('Menu Harian')->assertSee('Hari ini')->assertSee('Simpan menu hari ini');
        $this->get('/owner/menu-harian?tanggal=bukan-tanggal')->assertOk();

        $this->actingAs(User::where('role', 'staf')->first())->get('/owner/menu-harian')->assertForbidden();
    }

    public function test_simpan_menu_untuk_besok(): void
    {
        $besok = Carbon::tomorrow();
        $ids = Menu::limit(3)->pluck('id')->all();

        $this->actingAs($this->owner)->put('/owner/menu-harian', ['tanggal' => $besok->toDateString(), 'menu_ids' => $ids])
            ->assertRedirect('/owner/menu-harian?tanggal=' . $besok->toDateString())
            ->assertSessionHas('status');
        $this->assertSame(3, $this->jumlahMenu($besok));

        // Ubah: tinggal 1 menu (yang lain terhapus, tidak dobel)
        $this->put('/owner/menu-harian', ['tanggal' => $besok->toDateString(), 'menu_ids' => [$ids[0], $ids[0]]]);
        $this->assertSame(1, $this->jumlahMenu($besok));

        // Kosongkan
        $this->put('/owner/menu-harian', ['tanggal' => $besok->toDateString()]);
        $this->assertSame(0, $this->jumlahMenu($besok));
    }

    public function test_tanggal_lewat_dan_menu_nonaktif_ditolak(): void
    {
        $kemarin = Carbon::yesterday()->toDateString();
        $this->actingAs($this->owner)->get('/owner/menu-harian?tanggal=' . $kemarin)
            ->assertOk()->assertSee('hanya bisa dilihat')->assertDontSee('Simpan menu');

        $this->put('/owner/menu-harian', ['tanggal' => $kemarin, 'menu_ids' => [Menu::first()->id]])
            ->assertSessionHasErrors(['tanggal' => 'Menu harian untuk tanggal yang sudah lewat tidak bisa diubah.']);

        $nonaktif = Menu::first();
        $nonaktif->update(['is_active' => false]);
        $this->put('/owner/menu-harian', ['tanggal' => Carbon::tomorrow()->toDateString(), 'menu_ids' => [$nonaktif->id]])
            ->assertSessionHasErrors('menu_ids.0');
    }

    public function test_salin_dari_hari_sebelumnya(): void
    {
        $hariIni = Carbon::today();
        $besok = Carbon::tomorrow();
        $jumlahHariIni = $this->jumlahMenu($hariIni);
        $this->assertGreaterThan(0, $jumlahHariIni);

        $this->actingAs($this->owner)->get('/owner/menu-harian?tanggal=' . $besok->toDateString())->assertSee('Salin dari');

        $this->post('/owner/menu-harian/salin', ['tanggal' => $besok->toDateString(), 'dari' => $hariIni->toDateString()])
            ->assertSessionHas('status');
        $this->assertSame($jumlahHariIni, $this->jumlahMenu($besok));
    }

    public function test_pelanggan_melihat_menu_yang_dipilih(): void
    {
        $hariIni = Carbon::today()->toDateString();
        $soto = Menu::create(['category_id' => Menu::first()->category_id, 'name' => 'Soto Betawi Spesial', 'price' => 20000]);

        $this->actingAs($this->owner)->put('/owner/menu-harian', ['tanggal' => $hariIni, 'menu_ids' => [$soto->id]]);

        $pelanggan = User::where('phone', '081300000001')->first();
        $this->actingAs($pelanggan)->get('/pelanggan/dashboard')
            ->assertSee('Soto Betawi Spesial');
    }
}
