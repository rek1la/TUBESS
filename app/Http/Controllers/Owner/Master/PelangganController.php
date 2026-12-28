<?php

namespace App\Http\Controllers\Owner\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PelangganController extends Controller
{
    public function index(Request $request): View
    {
        $urutan = [
            'terbaru' => ['created_at', 'desc'],
            'nama' => ['name', 'asc'],
            'paling_sering' => ['orders_count', 'desc'],
            'belanja_terbanyak' => ['orders_sum_total', 'desc'],
        ];
        $pilihUrut = array_key_exists($request->query('urut'), $urutan) ? $request->query('urut') : 'terbaru';
        [$kolom, $arah] = $urutan[$pilihUrut];

        $pelanggan = User::where('role', 'pelanggan')
            ->withCount(['orders' => fn ($q) => $q->where('status', '!=', 'dibatalkan')])
            ->withSum(['orders' => fn ($q) => $q->where('status', '!=', 'dibatalkan')->where('payment_status', 'lunas')], 'total')
            ->withMax('orders', 'delivery_date')
            ->when($request->filled('cari'), function ($q) use ($request) {
                $kata = '%' . $request->query('cari') . '%';
                $q->where(fn ($q) => $q->where('name', 'like', $kata)->orWhere('phone', 'like', $kata)->orWhere('email', 'like', $kata));
            })
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy($kolom, $arah)
            ->paginate(15)
            ->withQueryString();

        return view('owner.master.pelanggan.index', compact('pelanggan', 'pilihUrut'));
    }

    public function edit(User $pelanggan): View
    {
        $this->pastikanPelanggan($pelanggan);

        return view('owner.master.pelanggan.edit', compact('pelanggan'));
    }

    public function update(Request $request, User $pelanggan): RedirectResponse
    {
        $this->pastikanPelanggan($pelanggan);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['required', 'regex:/^08[0-9]{8,11}$/', Rule::unique('users', 'phone')->ignore($pelanggan->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($pelanggan->id)],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'phone.required' => 'No. telepon wajib diisi.',
            'phone.regex' => 'No. telepon harus diawali 08 dan berisi 10–13 angka.',
            'phone.unique' => 'No. telepon ini sudah dipakai akun lain.',
            'email.email' => 'Format email tidak valid. Contoh: nama@email.com',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
        ]);
        $data['email'] = $data['email'] ?: null;
        $pelanggan->update($data);

        return redirect()->route('owner.master.pelanggan.index')->with('status', "Data {$pelanggan->name} diperbarui.");
    }

    // Nonaktifkan = tidak bisa login lagi, tapi riwayat pesanannya tetap ada
    public function toggle(User $pelanggan): RedirectResponse
    {
        $this->pastikanPelanggan($pelanggan);
        $pelanggan->update(['is_active' => ! $pelanggan->is_active]);

        return back()->with('status', "Akun {$pelanggan->name} sekarang " . ($pelanggan->is_active ? 'aktif' : 'nonaktif (tidak bisa login)') . '.');
    }

    private function pastikanPelanggan(User $user): void
    {
        abort_unless($user->role === 'pelanggan', 404);
    }
}
