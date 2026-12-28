<?php

namespace App\Http\Controllers\Owner\Master;

use App\Http\Controllers\Controller;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(): View
    {
        return view('owner.master.pembayaran.index', [
            'methods' => PaymentMethod::withCount('orders')->orderBy('id')->get(),
        ]);
    }

    public function create(): View
    {
        return view('owner.master.pembayaran.form', ['method' => new PaymentMethod(['type' => 'transfer', 'is_active' => true])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validasi($request, new PaymentMethod());
        $method = PaymentMethod::create($data);

        return redirect()->route('owner.master.pembayaran.index')->with('status', "Metode \"{$method->name}\" ditambahkan.");
    }

    public function edit(PaymentMethod $pembayaran): View
    {
        return view('owner.master.pembayaran.form', ['method' => $pembayaran]);
    }

    public function update(Request $request, PaymentMethod $pembayaran): RedirectResponse
    {
        $data = $this->validasi($request, $pembayaran);

        if (! $data['is_active'] && $pembayaran->is_active && $this->satuSatunyaYangAktif($pembayaran)) {
            return back()->withInput()->with('error', 'Minimal harus ada satu metode pembayaran yang aktif.');
        }

        $pembayaran->update($data);

        return redirect()->route('owner.master.pembayaran.index')->with('status', "Metode \"{$pembayaran->name}\" diperbarui.");
    }

    public function destroy(PaymentMethod $pembayaran): RedirectResponse
    {
        if ($pembayaran->orders()->exists()) {
            return back()->with('error', "Metode \"{$pembayaran->name}\" sudah dipakai di pesanan, jadi tidak bisa dihapus. Nonaktifkan saja.");
        }
        if ($pembayaran->is_active && $this->satuSatunyaYangAktif($pembayaran)) {
            return back()->with('error', 'Minimal harus ada satu metode pembayaran yang aktif.');
        }

        if ($pembayaran->qris_image) {
            Storage::disk('public')->delete($pembayaran->qris_image);
        }
        $pembayaran->delete();

        return back()->with('status', "Metode \"{$pembayaran->name}\" dihapus.");
    }

    private function satuSatunyaYangAktif(PaymentMethod $method): bool
    {
        return ! PaymentMethod::where('is_active', true)->whereKeyNot($method->id)->exists();
    }

    private function validasi(Request $request, PaymentMethod $method): array
    {
        // QRIS wajib punya gambar: wajib upload kalau belum ada gambar sebelumnya
        $gambarWajib = $request->input('type') === 'qris' && ! $method->qris_image;

        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(PaymentMethod::JENIS))],
            'name' => ['required', 'string', 'max:50'],
            'account_number' => ['required_if:type,transfer', 'nullable', 'string', 'max:50'],
            'qris_image' => [$gambarWajib ? 'required' : 'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['boolean'],
        ], [
            'type.required' => 'Pilih jenis pembayaran.',
            'name.required' => 'Nama metode wajib diisi. Contoh: Transfer BCA',
            'name.max' => 'Nama metode maksimal 50 karakter.',
            'account_number.required_if' => 'No. rekening wajib diisi untuk transfer bank.',
            'qris_image.required' => 'Upload gambar kode QRIS.',
            'qris_image.image' => 'File harus berupa gambar.',
            'qris_image.mimes' => 'Gambar harus JPG, PNG, atau WEBP.',
            'qris_image.max' => 'Ukuran gambar maksimal 2 MB.',
        ]);

        $data['is_active'] = $request->boolean('is_active');
        if ($data['type'] !== 'transfer') {
            $data['account_number'] = null;
        }

        if ($request->hasFile('qris_image')) {
            if ($method->qris_image) {
                Storage::disk('public')->delete($method->qris_image);
            }
            $data['qris_image'] = $request->file('qris_image')->store('qris', 'public');
        } else {
            unset($data['qris_image']);
        }

        return $data;
    }
}
