<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\User;
use App\Support\Pengaturan;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DataMasterTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
        Storage::fake('public');
        $this->owner = User::where('role', 'owner')->first();
    }

    public function test_semua_halaman_terbuka_untuk_owner_saja(): void
    {
        $staf = User::where('role', 'staf')->first();
        $pelanggan = User::where('role', 'pelanggan')->first();
        $halaman = ['/owner/master/pembayaran', '/owner/master/pembayaran/create', '/owner/master/staf', '/owner/master/staf/create',
            '/owner/master/pelanggan', "/owner/master/pelanggan/{$pelanggan->id}/edit", "/owner/master/staf/{$staf->id}/edit", '/owner/pengaturan'];

        foreach ($halaman as $url) {
            $this->actingAs($this->owner)->get($url)->assertOk();
            $this->actingAs($staf)->get($url)->assertForbidden();
        }
    }

    public function test_metode_pembayaran_qris_dan_transfer(): void
    {
        $this->actingAs($this->owner);
        // QRIS tanpa gambar ditolak
        $this->post('/owner/master/pembayaran', ['type' => 'qris', 'name' => 'QRIS 2', 'is_active' => '1'])
            ->assertSessionHasErrors(['qris_image' => 'Upload gambar kode QRIS.']);
        // Transfer tanpa no. rekening ditolak
        $this->post('/owner/master/pembayaran', ['type' => 'transfer', 'name' => 'Transfer BRI', 'is_active' => '1'])
            ->assertSessionHasErrors(['account_number' => 'No. rekening wajib diisi untuk transfer bank.']);

        $this->post('/owner/master/pembayaran', ['type' => 'transfer', 'name' => 'Transfer BRI', 'account_number' => '0099 a.n. Mama', 'is_active' => '1'])
            ->assertRedirect('/owner/master/pembayaran');
        $this->assertDatabaseHas('payment_methods', ['name' => 'Transfer BRI', 'account_number' => '0099 a.n. Mama']);

        // Upload gambar QRIS ke metode QRIS yang sudah ada → tampil di checkout pelanggan
        $qris = PaymentMethod::where('type', 'qris')->first();
        $this->put("/owner/master/pembayaran/{$qris->id}", ['type' => 'qris', 'name' => 'QRIS', 'is_active' => '1',
            'qris_image' => UploadedFile::fake()->image('qr.png', 300, 300)])->assertRedirect();
        Storage::disk('public')->assertExists($qris->fresh()->qris_image);
    }

    public function test_metode_yang_dipakai_tidak_bisa_dihapus_dan_minimal_satu_aktif(): void
    {
        $this->actingAs($this->owner);
        $dipakai = PaymentMethod::has('orders')->first();
        $this->delete("/owner/master/pembayaran/{$dipakai->id}")->assertSessionHas('error');
        $this->assertNotNull($dipakai->fresh());

        // Nonaktifkan semua kecuali satu, lalu coba nonaktifkan yang terakhir
        $semua = PaymentMethod::all();
        foreach ($semua->slice(1) as $m) {
            $m->update(['is_active' => false]);
        }
        $terakhir = $semua->first();
        $this->put("/owner/master/pembayaran/{$terakhir->id}", ['type' => $terakhir->type, 'name' => $terakhir->name,
            'account_number' => $terakhir->account_number ?? '1', 'is_active' => '0'])->assertSessionHas('error');
        $this->assertTrue($terakhir->fresh()->is_active);
    }

    public function test_akun_staf_tambah_login_ubah_hapus(): void
    {
        $this->actingAs($this->owner)->post('/owner/master/staf', [
            'name' => 'Dina', 'email' => 'dina@kedai.test', 'phone' => '081277778888',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123', 'is_active' => '1',
        ])->assertRedirect('/owner/master/staf');
        $dina = User::where('email', 'dina@kedai.test')->first();
        $this->assertSame('staf', $dina->role);

        // Staf baru bisa login dan membuka halaman pesanan
        $this->post('/logout');
        $this->post('/login', ['login' => '081277778888', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->get('/kelola/pesanan')->assertOk();
        $this->post('/logout');

        // Ubah tanpa ganti password
        $this->actingAs($this->owner)->put("/owner/master/staf/{$dina->id}", ['name' => 'Dina S', 'email' => 'dina@kedai.test', 'phone' => '081277778888', 'is_active' => '1']);
        $this->assertSame('Dina S', $dina->fresh()->name);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('rahasia123', $dina->fresh()->password));

        // Email kembar ditolak
        $this->post('/owner/master/staf', ['name' => 'X', 'email' => 'owner@kedai.test', 'phone' => '081200001111', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['email' => 'Email ini sudah dipakai akun lain.']);

        // Halaman staf tidak bisa dipakai untuk mengubah pelanggan
        $pelanggan = User::where('role', 'pelanggan')->first();
        $this->get("/owner/master/staf/{$pelanggan->id}/edit")->assertNotFound();

        $this->delete("/owner/master/staf/{$dina->id}")->assertSessionHas('status');
        $this->assertNull($dina->fresh());
    }

    public function test_pelanggan_cari_ubah_nonaktifkan(): void
    {
        $rina = User::where('phone', '081300000001')->first();
        $this->actingAs($this->owner);
        $this->get('/owner/master/pelanggan?cari=Rina')->assertSee('Rina')->assertDontSee('Hendra');
        $this->get('/owner/master/pelanggan?urut=belanja_terbanyak')->assertOk();

        $this->put("/owner/master/pelanggan/{$rina->id}", ['name' => 'Rina Amelia', 'phone' => '081300000001', 'email' => 'rina@mail.com'])->assertRedirect();
        $this->assertSame('Rina Amelia', $rina->fresh()->name);

        $this->patch("/owner/master/pelanggan/{$rina->id}/toggle");
        $this->assertFalse($rina->fresh()->is_active);
        $this->post('/logout');
        $this->post('/login', ['login' => '081300000001', 'password' => 'password'])->assertSessionHasErrors('login');
        $this->assertTrue(Order::where('user_id', $rina->id)->exists()); // riwayat tetap ada
    }

    public function test_pengaturan_toko(): void
    {
        $this->actingAs($this->owner)->put('/owner/pengaturan', [
            'nama_toko' => 'Dapur Mama Iqbal', 'whatsapp' => '0812-3456-7890', 'jam_batas_pesan' => '10:30',
            'latitude' => '-6.25', 'longitude' => '106.80', 'batas_antar_gratis_km' => '4',
        ])->assertSessionHas('status');

        $this->assertSame('6281234567890', Pengaturan::nomorWhatsapp());
        $this->assertSame('10:30', Pengaturan::jamBatasPesan());
        $this->assertSame([-6.25, 106.80], Pengaturan::lokasiKedai());
        $this->assertSame(4.0, Pengaturan::batasAntarGratisKm());

        // Nama toko tampil di layout
        $this->get('/owner/dashboard')->assertSee('Dapur Mama Iqbal');
        $this->post('/logout');
        $this->get('/login')->assertSee('Dapur Mama Iqbal');

        // Validasi
        $this->actingAs($this->owner)->put('/owner/pengaturan', ['nama_toko' => '', 'whatsapp' => '12', 'jam_batas_pesan' => '25:99',
            'latitude' => 'abc', 'longitude' => '1', 'batas_antar_gratis_km' => '-1'])
            ->assertSessionHasErrors(['nama_toko', 'whatsapp', 'jam_batas_pesan', 'latitude', 'batas_antar_gratis_km']);

        // Jam batas dikosongkan = tanpa batas
        $this->put('/owner/pengaturan', ['nama_toko' => 'X', 'whatsapp' => '6281234567890', 'jam_batas_pesan' => '',
            'latitude' => '-6.25', 'longitude' => '106.80', 'batas_antar_gratis_km' => '3']);
        $this->assertNull(Pengaturan::jamBatasPesan());
    }
}
