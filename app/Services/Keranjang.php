<?php

namespace App\Services;

use App\Models\DailyMenu;
use App\Models\Menu;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Keranjang belanja pesan harian, disimpan di session (bukan database).
 * Isi keranjang otomatis kosong lagi kalau sudah ganti hari.
 */
class Keranjang
{
    protected string $session = 'keranjang';

    protected function data(): array
    {
        $data = session($this->session);
        $hariIni = Carbon::today()->toDateString();

        if (! $data || ($data['tanggal'] ?? null) !== $hariIni) {
            return ['tanggal' => $hariIni, 'items' => []];
        }

        return $data;
    }

    protected function simpan(array $data): void
    {
        session([$this->session => $data]);
    }

    // Menu yang boleh ada di keranjang ini: harian = hanya menu hari ini
    protected function idMenuTersedia(): array
    {
        return DailyMenu::whereDate('date', Carbon::today())->pluck('menu_id')->all();
    }

    // Menu yang sama tapi request-nya beda dijadikan baris terpisah
    private function kunci(int $menuId, ?string $pedas, bool $sambal, ?string $catatan): string
    {
        return substr(md5(implode('|', [$menuId, $pedas, (int) $sambal, $catatan])), 0, 12);
    }

    public function tambah(int $menuId, int $qty, ?string $pedas, bool $sambal, ?string $catatan): void
    {
        $data = $this->data();
        $kunci = $this->kunci($menuId, $pedas, $sambal, $catatan);

        if (isset($data['items'][$kunci])) {
            $data['items'][$kunci]['qty'] += $qty;
        } else {
            $data['items'][$kunci] = [
                'menu_id' => $menuId,
                'qty' => $qty,
                'spice_request' => $pedas,
                'sambal_separate' => $sambal,
                'note' => $catatan,
            ];
        }

        $this->simpan($data);
    }

    public function ubahJumlah(string $kunci, int $qty): void
    {
        $data = $this->data();
        if (isset($data['items'][$kunci])) {
            $data['items'][$kunci]['qty'] = $qty;
            $this->simpan($data);
        }
    }

    public function hapus(string $kunci): void
    {
        $data = $this->data();
        unset($data['items'][$kunci]);
        $this->simpan($data);
    }

    public function kosongkan(): void
    {
        session()->forget($this->session);
    }

    /**
     * Isi keranjang lengkap dengan data menu dan subtotal.
     * Menu yang sudah tidak ada di menu hari ini / nonaktif dibuang otomatis.
     */
    public function items(): Collection
    {
        $data = $this->data();
        if (empty($data['items'])) {
            return collect();
        }

        $menuTersedia = $this->idMenuTersedia();
        $menus = Menu::whereIn('id', array_column($data['items'], 'menu_id'))->where('is_active', true)->get()->keyBy('id');

        $hasil = collect();
        $adaYangDibuang = false;
        foreach ($data['items'] as $kunci => $item) {
            $menu = $menus[$item['menu_id']] ?? null;
            if (! $menu || ! in_array($menu->id, $menuTersedia)) {
                unset($data['items'][$kunci]);
                $adaYangDibuang = true;
                continue;
            }
            $hasil->push((object) array_merge($item, [
                'kunci' => $kunci,
                'menu' => $menu,
                'subtotal' => $menu->price * $item['qty'],
            ]));
        }

        if ($adaYangDibuang) {
            $this->simpan($data);
        }

        return $hasil;
    }

    public function jumlahItem(): int
    {
        return array_sum(array_column($this->data()['items'], 'qty'));
    }
}
