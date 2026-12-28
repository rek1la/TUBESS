<?php

namespace App\Http\Controllers\Owner\Master;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StafController extends Controller
{
    public function index(): View
    {
        return view('owner.master.staf.index', [
            'stafs' => User::where('role', 'staf')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('owner.master.staf.form', ['staf' => new User(['is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, null);
        $staf = User::create($data + ['role' => 'staf']);

        return redirect()->route('owner.master.staf.index')->with('status', "Akun staf {$staf->name} dibuat. Dia bisa login pakai email atau no. telepon.");
    }

    public function edit(User $staf): View
    {
        $this->pastikanStaf($staf);

        return view('owner.master.staf.form', compact('staf'));
    }

    public function update(Request $request, User $staf): RedirectResponse
    {
        $this->pastikanStaf($staf);
        $data = $this->validasi($request, $staf);
        if (empty($data['password'])) {
            unset($data['password']); // password tidak diganti
        }
        $staf->update($data);

        return redirect()->route('owner.master.staf.index')->with('status', "Akun {$staf->name} diperbarui.");
    }

    public function destroy(User $staf): RedirectResponse
    {
        $this->pastikanStaf($staf);
        $staf->delete();

        return back()->with('status', "Akun staf {$staf->name} dihapus.");
    }

    // Halaman ini hanya mengelola akun berperan staf
    private function pastikanStaf(User $user): void
    {
        abort_unless($user->role === 'staf', 404);
    }

    private function validasi(Request $request, ?User $staf): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staf?->id)],
            'phone' => ['required', 'regex:/^08[0-9]{8,11}$/', Rule::unique('users', 'phone')->ignore($staf?->id)],
            'password' => [$staf ? 'nullable' : 'required', 'confirmed', Password::min(8)],
            'is_active' => ['boolean'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid. Contoh: nama@email.com',
            'email.unique' => 'Email ini sudah dipakai akun lain.',
            'phone.required' => 'No. telepon wajib diisi.',
            'phone.regex' => 'No. telepon harus diawali 08 dan berisi 10–13 angka.',
            'phone.unique' => 'No. telepon ini sudah dipakai akun lain.',
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
