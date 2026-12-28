<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\DailyMenu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DailyMenuController extends Controller
{
    // Halaman pilih menu untuk satu tanggal
    public function index(Request $request): View
    {
        $tanggal = $this->ambilTanggal($request->query('tanggal'));
        $hariIni = Carbon::today();

        // Menu yang sudah dipilih untuk tanggal ini
        $terpilih = DailyMenu::whereDate('date', $tanggal)->pluck('menu_id')->all();

        // Semua menu aktif, dikelompokkan per kategori
        $categories = Category::with(['menus' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->orderBy('name')
            ->get()
            ->filter(fn ($category) => $category->menus->isNotEmpty());

        // Ringkasan 7 hari mulai hari ini: berapa menu yang sudah diatur per tanggal
        $jumlahPerTanggal = DailyMenu::whereDate('date', '>=', $hariIni->toDateString())
            ->whereDate('date', '<=', $hariIni->copy()->addDays(6)->toDateString())
            ->selectRaw('DATE(date) as tgl, COUNT(*) as jumlah')
            ->groupBy('tgl')
            ->pluck('jumlah', 'tgl');

        $mingguIni = collect(range(0, 6))->map(function ($i) use ($hariIni, $jumlahPerTanggal) {
            $hari = $hariIni->copy()->addDays($i);

            return ['tanggal' => $hari, 'jumlah' => (int) ($jumlahPerTanggal[$hari->toDateString()] ?? 0)];
        });

        // Tanggal terakhir sebelum tanggal ini yang punya menu harian (untuk tombol "salin")
        $tanggalSebelumnya = DailyMenu::whereDate('date', '<', $tanggal->toDateString())->max('date');

        return view('owner.daily-menus.index', [
            'tanggal' => $tanggal,
            'hariIni' => $hariIni,
            'bisaDiubah' => $tanggal->gte($hariIni), // tanggal lewat hanya bisa dilihat
            'terpilih' => $terpilih,
            'categories' => $categories,
            'mingguIni' => $mingguIni,
            'tanggalSebelumnya' => $tanggalSebelumnya ? Carbon::parse($tanggalSebelumnya) : null,
        ]);
    }

    // Simpan pilihan menu untuk satu tanggal
    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'menu_ids' => ['nullable', 'array'],
            'menu_ids.*' => ['integer', Rule::exists('menus', 'id')->where('is_active', true)],
        ], [
            'tanggal.required' => 'Tanggal wajib dipilih.',
            'tanggal.date' => 'Format tanggal tidak valid.',
            'tanggal.after_or_equal' => 'Menu harian untuk tanggal yang sudah lewat tidak bisa diubah.',
            'menu_ids.*.exists' => 'Ada menu yang tidak ditemukan atau sudah nonaktif.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();
        $menuIds = array_map('intval', $data['menu_ids'] ?? []);

        $this->simpanPilihan($tanggal, $menuIds);

        return redirect()->route('owner.daily-menus.index', ['tanggal' => $tanggal->toDateString()])
            ->with('status', count($menuIds)
                ? count($menuIds) . ' menu disimpan untuk ' . $tanggal->translatedFormat('l, d F Y') . '.'
                : 'Menu harian ' . $tanggal->translatedFormat('l, d F Y') . ' dikosongkan.');
    }

    // Salin pilihan menu dari tanggal sebelumnya ke tanggal ini
    public function copy(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'tanggal' => ['required', 'date', 'after_or_equal:today'],
            'dari' => ['required', 'date', 'before:tanggal'],
        ], [
            'tanggal.after_or_equal' => 'Menu harian untuk tanggal yang sudah lewat tidak bisa diubah.',
            'dari.before' => 'Tanggal sumber harus sebelum tanggal tujuan.',
        ]);

        $tanggal = Carbon::parse($data['tanggal'])->startOfDay();
        $dari = Carbon::parse($data['dari'])->startOfDay();

        // Hanya menu yang masih aktif yang ikut disalin
        $menuIds = DailyMenu::whereDate('date', $dari)
            ->whereHas('menu', fn ($q) => $q->where('is_active', true))
            ->pluck('menu_id')
            ->all();

        $this->simpanPilihan($tanggal, $menuIds);

        return redirect()->route('owner.daily-menus.index', ['tanggal' => $tanggal->toDateString()])
            ->with('status', count($menuIds) . ' menu disalin dari ' . $dari->translatedFormat('l, d F Y') . '. Cek lagi lalu ubah kalau perlu.');
    }

    // Ganti isi menu harian satu tanggal dengan daftar menu yang baru
    private function simpanPilihan(Carbon $tanggal, array $menuIds): void
    {
        DB::transaction(function () use ($tanggal, $menuIds) {
            DailyMenu::whereDate('date', $tanggal)->whereNotIn('menu_id', $menuIds)->delete();

            $sudahAda = DailyMenu::whereDate('date', $tanggal)->pluck('menu_id')->all();
            foreach (array_diff($menuIds, $sudahAda) as $menuId) {
                DailyMenu::create(['menu_id' => $menuId, 'date' => $tanggal]);
            }
        });
    }

    // Baca ?tanggal=... dari alamat; kalau kosong atau salah, pakai hari ini
    private function ambilTanggal(?string $nilai): Carbon
    {
        try {
            return $nilai ? Carbon::createFromFormat('Y-m-d', $nilai)->startOfDay() : Carbon::today();
        } catch (\Throwable) {
            return Carbon::today();
        }
    }
}
