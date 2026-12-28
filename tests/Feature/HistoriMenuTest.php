<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Menu;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class HistoriMenuTest extends TestCase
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

    public function test_halaman_tampil_dan_staf_ditolak(): void
    {
        $r = $this->actingAs($this->owner)->get('/owner/menus')->assertOk()->assertSee('Histori Menu')->assertSee('Nasi Ayam Geprek');

        $staf = User::where('role', 'staf')->first();
        $this->actingAs($staf)->get('/owner/menus')->assertForbidden();
        $this->actingAs($staf)->post('/owner/menus', [])->assertForbidden();
    }

    public function test_cari_filter_urut(): void
    {
        $this->actingAs($this->owner);
        $this->get('/owner/menus?cari=nasi')->assertSee('Nasi Rendang')->assertDontSee('Es Jeruk');
        $minuman = Category::where('name', 'Minuman')->first();
        $this->get('/owner/menus?kategori=' . $minuman->id)->assertSee('Es Jeruk')->assertDontSee('Nasi Rendang');
        $this->get('/owner/menus?urut=harga_termahal')->assertSeeInOrder(['Nasi Rendang', 'Nasi Cumi Hitam', 'Nasi Ayam Bakar']);
        Menu::where('name', 'Es Jeruk')->update(['is_active' => false]);
        $this->get('/owner/menus?status=nonaktif')->assertSee('Es Jeruk')->assertDontSee('Nasi Rendang');
    }

    public function test_tambah_menu_dengan_foto(): void
    {
        Storage::fake('public');
        $cat = Category::first();
        $this->actingAs($this->owner)->post('/owner/menus', [
            'name' => 'Soto Ayam', 'category_id' => $cat->id, 'price' => 17000,
            'description' => 'Kuah kuning', 'is_active' => '1',
            'photo' => UploadedFile::fake()->image('soto.jpg', 400, 400),
        ])->assertRedirect('/owner/menus')->assertSessionHas('status');

        $menu = Menu::where('name', 'Soto Ayam')->first();
        $this->assertTrue($menu->is_active);
        Storage::disk('public')->assertExists($menu->photo);
    }

    public function test_validasi_pesan_indonesia(): void
    {
        $this->actingAs($this->owner)->post('/owner/menus', [
            'name' => 'Nasi Rendang', 'category_id' => '', 'price' => 'abc',
            'photo' => UploadedFile::fake()->create('dok.pdf', 100, 'application/pdf'),
        ])->assertSessionHasErrors([
            'name' => 'Nama menu ini sudah ada di histori menu.',
            'category_id' => 'Pilih kategori menu.',
            'price' => 'Harga harus berupa angka tanpa titik/koma. Contoh: 18000',
            'photo' => 'File harus berupa gambar.',
        ]);
    }

    public function test_ubah_menu_nama_sendiri_boleh_dan_ganti_foto(): void
    {
        Storage::fake('public');
        $menu = Menu::where('name', 'Nasi Rendang')->first();
        $this->actingAs($this->owner)->put("/owner/menus/{$menu->id}", [
            'name' => 'Nasi Rendang', 'category_id' => $menu->category_id, 'price' => 27000, 'is_active' => '0',
            'photo' => UploadedFile::fake()->image('r.png'),
        ])->assertRedirect('/owner/menus');
        $menu->refresh();
        $this->assertSame(27000, (int) $menu->price);
        $this->assertFalse($menu->is_active);
        $lama = $menu->photo;
        Storage::disk('public')->assertExists($lama);

        $this->put("/owner/menus/{$menu->id}", [
            'name' => 'Nasi Rendang', 'category_id' => $menu->category_id, 'price' => 27000, 'is_active' => '1', 'hapus_foto' => '1',
        ]);
        Storage::disk('public')->assertMissing($lama);
        $this->assertNull($menu->fresh()->photo);
        $this->get("/owner/menus/{$menu->id}/edit")->assertOk()->assertSee('Ubah menu');
    }

    public function test_hapus_menu_yang_sudah_dipesan_ditolak(): void
    {
        $dipesan = Menu::has('orderItems')->first();
        $this->actingAs($this->owner)->from('/owner/menus')->delete("/owner/menus/{$dipesan->id}")
            ->assertRedirect('/owner/menus')->assertSessionHas('error');
        $this->assertNotNull($dipesan->fresh());

        $baru = Menu::create(['category_id' => Category::first()->id, 'name' => 'Menu Coba', 'price' => 1000]);
        $this->delete("/owner/menus/{$baru->id}")->assertSessionHas('status');
        $this->assertNull($baru->fresh());
    }

    public function test_toggle_aktif(): void
    {
        $menu = Menu::first();
        $this->actingAs($this->owner)->patch("/owner/menus/{$menu->id}/toggle");
        $this->assertFalse($menu->fresh()->is_active);
        $this->patch("/owner/menus/{$menu->id}/toggle");
        $this->assertTrue($menu->fresh()->is_active);
    }

    public function test_kategori_crud(): void
    {
        $this->actingAs($this->owner);
        $this->post('/owner/categories', ['name' => 'Sambal'])->assertSessionHas('status');
        $this->post('/owner/categories', ['name' => 'Sambal'])->assertSessionHasErrors(['name' => 'Kategori dengan nama ini sudah ada.']);
        $c = Category::where('name', 'Sambal')->first();
        $this->get("/owner/categories/{$c->id}/edit")->assertOk();
        $this->put("/owner/categories/{$c->id}", ['name' => 'Aneka Sambal'])->assertRedirect('/owner/categories');
        $this->delete("/owner/categories/{$c->id}")->assertSessionHas('status');
        $this->assertNull($c->fresh());

        $dipakai = Category::has('menus')->first();
        $this->delete("/owner/categories/{$dipakai->id}")->assertSessionHas('error');
        $this->assertNotNull($dipakai->fresh());
    }
}
