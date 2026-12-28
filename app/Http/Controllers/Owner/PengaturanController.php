<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Support\Pengaturan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PengaturanController extends Controller
{
    public function index(): View
    {
        [$lat, $lng] = Pengaturan::lokasiKedai();

        return view('owner.pengaturan.index', [
            'namaToko' => Pengaturan::namaToko(),
            'whatsapp' => Pengaturan::nomorWhatsapp(),
            'jamBatas' => Pengaturan::jamBatasPesan(),
            'latitude' => $lat,
            'longitude' => $lng,
            'batasGratis' => Pengaturan::batasAntarGratisKm(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        // No. WA boleh ditulis 08..., otomatis diubah ke 628... untuk tautan wa.me
        $request->merge(['whatsapp' => preg_replace('/^0/', '62', preg_replace('/\D/', '', (string) $request->input('whatsapp')))]);

        $data = $request->validate([
            'nama_toko' => ['required', 'string', 'max:60'],
            'whatsapp' => ['required', 'regex:/^62[0-9]{8,13}$/'],
            'jam_batas_pesan' => ['nullable', 'date_format:H:i'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'batas_antar_gratis_km' => ['required', 'numeric', 'min:0', 'max:50'],
        ], [
            'nama_toko.required' => 'Nama toko wajib diisi.',
            'nama_toko.max' => 'Nama toko maksimal 60 karakter.',
            'whatsapp.required' => 'No. WhatsApp wajib diisi.',
            'whatsapp.regex' => 'No. WhatsApp tidak valid. Contoh: 081234567890',
            'jam_batas_pesan.date_format' => 'Format jam harus JJ:MM, contoh 10:00.',
            'latitude.required' => 'Latitude kedai wajib diisi.',
            'latitude.numeric' => 'Latitude harus angka, contoh -6.2297',
            'longitude.required' => 'Longitude kedai wajib diisi.',
            'longitude.numeric' => 'Longitude harus angka, contoh 106.8295',
            'batas_antar_gratis_km.required' => 'Batas antar gratis wajib diisi.',
            'batas_antar_gratis_km.numeric' => 'Batas antar gratis harus angka (km).',
            'batas_antar_gratis_km.max' => 'Batas antar gratis maksimal 50 km.',
        ]);

        Pengaturan::simpan('nama_toko', $data['nama_toko']);
        Pengaturan::simpan('whatsapp', $data['whatsapp']);
        Pengaturan::simpan('jam_batas_pesan', $data['jam_batas_pesan'] ?? '');
        Pengaturan::simpan('lokasi_kedai', $data['latitude'] . ',' . $data['longitude']);
        Pengaturan::simpan('batas_antar_gratis_km', (string) $data['batas_antar_gratis_km']);

        return back()->with('status', 'Pengaturan toko disimpan.');
    }
}
