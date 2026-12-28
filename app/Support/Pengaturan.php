<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

// Membaca pengaturan toko dari tabel settings
class Pengaturan
{
    public static function get(string $key, ?string $default = null): ?string
    {
        return DB::table('settings')->where('key', $key)->value('value') ?? $default;
    }

    // Titik lokasi kedai: [latitude, longitude]
    public static function lokasiKedai(): array
    {
        [$lat, $lng] = array_map('floatval', explode(',', self::get('lokasi_kedai', '-6.2297,106.8295')));

        return [$lat, $lng];
    }

    public static function batasAntarGratisKm(): float
    {
        return (float) self::get('batas_antar_gratis_km', '3');
    }

    // Jam terakhir pesan harian, mis. "10:00". Kosong = tidak ada batas.
    public static function jamBatasPesan(): ?string
    {
        return self::get('jam_batas_pesan') ?: null;
    }

    public static function pesanHarianDitutup(): bool
    {
        $jam = self::jamBatasPesan();

        return $jam !== null && Carbon::now()->format('H:i') >= $jam;
    }

    public static function namaToko(): string
    {
        return self::get('nama_toko') ?: 'Dapur Kedai';
    }

    public static function simpan(string $key, ?string $value): void
    {
        DB::table('settings')->updateOrInsert(['key' => $key], ['value' => $value, 'updated_at' => now()]);
    }

    public static function nomorWhatsapp(): string
    {
        return self::get('whatsapp', '6281200000001');
    }
}
