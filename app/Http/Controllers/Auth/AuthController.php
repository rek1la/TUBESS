<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AuthController extends Controller
{
    // ===== LOGIN =====
    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'login.required' => 'Email atau no. telepon wajib diisi.',
            'password.required' => 'Password wajib diisi.',
        ]);

        // Kalau isinya ada "@", berarti email. Kalau tidak, berarti no. telepon.
        $kolom = filter_var($data['login'], FILTER_VALIDATE_EMAIL) ? 'email' : 'phone';

        $berhasil = Auth::attempt([
            $kolom => $data['login'],
            'password' => $data['password'],
            'is_active' => true, // akun yang dinonaktifkan owner tidak bisa login
        ], $request->boolean('remember'));

        if (! $berhasil) {
            return back()
                ->withErrors(['login' => 'Email/no. telepon atau password salah.'])
                ->onlyInput('login');
        }

        $request->session()->regenerate(); // keamanan: ganti ID sesi setelah login

        return redirect()->route('dashboard');
    }

    // ===== DAFTAR (khusus pelanggan) =====
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^08[0-9]{8,11}$/', 'unique:users,phone'],
            'email' => ['nullable', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'No. telepon wajib diisi.',
            'phone.regex' => 'No. telepon harus diawali 08 dan berisi 10–13 angka.',
            'phone.unique' => 'No. telepon ini sudah terdaftar. Silakan masuk.',
            'email.email' => 'Format email tidak valid. Contoh: nama@email.com',
            'email.unique' => 'Email ini sudah terdaftar. Silakan masuk.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        $user = User::create([
            'name' => $data['name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'password' => $data['password'], // otomatis di-hash oleh model User
            'role' => 'pelanggan',
        ]);

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('pelanggan.dashboard')
            ->with('status', 'Akun berhasil dibuat. Selamat datang, ' . $user->name . '!');
    }

    // ===== LOGOUT =====
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', 'Anda sudah keluar.');
    }

    // ===== Arahkan ke dashboard sesuai peran =====
    public function redirectDashboard(): RedirectResponse
    {
        return redirect()->route(match (Auth::user()->role) {
            'owner' => 'owner.dashboard',
            'staf' => 'staf.dashboard',
            default => 'pelanggan.dashboard',
        });
    }
}
