<?php

namespace App\Services;

use App\Models\Menu;

/**
 * Keranjang pre-order: terpisah dari keranjang harian,
 * boleh berisi semua menu aktif di histori, dan tidak kosong otomatis saat ganti hari.
 */
class KeranjangPreOrder extends Keranjang
{
    public const MINIMAL_MENU = 5;
    public const PALING_CEPAT_HARI = 3;
    public const PALING_LAMBAT_HARI = 14;

    protected string $session = 'keranjang_preorder';

    protected function data(): array
    {
        return session($this->session) ?: ['items' => []];
    }

    protected function idMenuTersedia(): array
    {
        return Menu::where('is_active', true)->pluck('id')->all();
    }

    public function kurangDariMinimal(): bool
    {
        return $this->jumlahItem() < self::MINIMAL_MENU;
    }
}
