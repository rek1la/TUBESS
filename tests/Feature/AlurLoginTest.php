<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AlurLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(DemoSeeder::class);
    }

    public function test_halaman_login_dan_daftar_tampil(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/login')->assertOk()->assertSee('Email atau no. telepon');
        $this->get('/daftar')->assertOk()->assertSee('Daftar akun');
    }

    public function test_tamu_dilempar_ke_login(): void
    {
        $this->get('/owner/dashboard')->assertRedirect('/login');
    }

    public function test_owner_login_email(): void
    {
        $this->post('/login', ['login' => 'owner@kedai.test', 'password' => 'password'])->assertRedirect('/dashboard');
        $this->get('/dashboard')->assertRedirect('/owner/dashboard');
        $r = $this->get('/owner/dashboard')->assertOk()->assertSee('Omzet bulan ini')->assertSee('Pre-order 14 hari ke depan');
    }

    public function test_staf_login_telepon_dan_ditolak_owner(): void
    {
        $this->post('/login', ['login' => '081200000002', 'password' => 'password'])->assertRedirect('/dashboard');
        $r = $this->get('/staf/dashboard')->assertOk()->assertSee('Antar hari ini');
        $this->get('/owner/dashboard')->assertForbidden();
    }

    public function test_pelanggan(): void
    {
        $this->post('/login', ['login' => '081300000001', 'password' => 'password']);
        $r = $this->get('/pelanggan/dashboard')->assertOk()->assertSee('Menu hari ini');
        $this->get('/staf/dashboard')->assertForbidden();
    }

    public function test_password_salah(): void
    {
        $this->from('/login')->post('/login', ['login' => 'owner@kedai.test', 'password' => 'salah'])
            ->assertRedirect('/login')->assertSessionHasErrors('login');
        $this->assertGuest();
    }

    public function test_daftar_dan_validasi(): void
    {
        $this->post('/daftar', ['name' => '', 'phone' => '123', 'password' => 'a', 'password_confirmation' => 'b'])
            ->assertSessionHasErrors(['name', 'phone', 'password']);
        $this->post('/daftar', ['name' => 'Tes', 'phone' => '081399998888', 'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertRedirect('/pelanggan/dashboard');
        $this->assertSame('pelanggan', User::where('phone', '081399998888')->first()->role);
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        User::where('phone', '081300000001')->update(['is_active' => false]);
        $this->post('/login', ['login' => '081300000001', 'password' => 'password'])->assertSessionHasErrors('login');
    }

    public function test_logout(): void
    {
        $this->post('/login', ['login' => 'owner@kedai.test', 'password' => 'password']);
        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_daftar_dengan_email_lalu_login_pakai_email(): void
    {
        $r = $this->get('/daftar')->assertOk()->assertSee('Email')->assertSee('data-toggle-password', false);

        $this->post('/daftar', ['name' => 'Budi', 'phone' => '081377776666', 'email' => 'budi@mail.com',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect('/pelanggan/dashboard');
        $this->post('/logout');
        $this->post('/login', ['login' => 'budi@mail.com', 'password' => 'rahasia123'])->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }

    public function test_email_salah_format_dan_kembar(): void
    {
        $this->post('/daftar', ['name' => 'A', 'phone' => '081377775555', 'email' => 'bukan-email',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['email' => 'Format email tidak valid. Contoh: nama@email.com']);
        $this->post('/daftar', ['name' => 'A', 'phone' => '081377775555', 'email' => 'owner@kedai.test',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])
            ->assertSessionHasErrors(['email' => 'Email ini sudah terdaftar. Silakan masuk.']);
    }

    public function test_daftar_tanpa_email_tetap_bisa(): void
    {
        $this->post('/daftar', ['name' => 'C', 'phone' => '081377774444', 'email' => '',
            'password' => 'rahasia123', 'password_confirmation' => 'rahasia123'])->assertRedirect('/pelanggan/dashboard');
        $this->assertNull(User::where('phone', '081377774444')->first()->email);
    }
}
