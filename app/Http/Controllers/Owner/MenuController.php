<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\MenuRequest;
use App\Models\Category;
use App\Models\Menu;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class MenuController extends Controller
{
    // Daftar menu + cari, filter, urutkan
    public function index(Request $request): View
    {
        $urutan = [
            'nama' => ['name', 'asc'],
            'harga_termurah' => ['price', 'asc'],
            'harga_termahal' => ['price', 'desc'],
            'terbaru' => ['created_at', 'desc'],
        ];
        $pilihUrut = array_key_exists($request->query('urut'), $urutan) ? $request->query('urut') : 'nama';
        [$kolom, $arah] = $urutan[$pilihUrut];

        $menus = Menu::with('category')
            ->withCount('orderItems')
            ->when($request->filled('cari'), fn ($q) => $q->where('name', 'like', '%' . $request->query('cari') . '%'))
            ->when($request->filled('kategori'), fn ($q) => $q->where('category_id', $request->query('kategori')))
            ->when($request->query('status') === 'aktif', fn ($q) => $q->where('is_active', true))
            ->when($request->query('status') === 'nonaktif', fn ($q) => $q->where('is_active', false))
            ->orderBy($kolom, $arah)
            ->paginate(10)
            ->withQueryString(); // supaya filter tidak hilang saat pindah halaman

        return view('owner.menus.index', [
            'menus' => $menus,
            'categories' => Category::orderBy('name')->get(),
            'pilihUrut' => $pilihUrut,
            'totalAktif' => Menu::where('is_active', true)->count(),
            'totalSemua' => Menu::count(),
        ]);
    }

    public function create(): View
    {
        return view('owner.menus.create', [
            'menu' => new Menu(['is_active' => true]),
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function store(MenuRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('menus', 'public');
        }

        $menu = Menu::create($data);

        return redirect()->route('owner.menus.index')
            ->with('status', "Menu \"{$menu->name}\" berhasil ditambahkan.");
    }

    public function edit(Menu $menu): View
    {
        return view('owner.menus.edit', [
            'menu' => $menu,
            'categories' => Category::orderBy('name')->get(),
        ]);
    }

    public function update(MenuRequest $request, Menu $menu): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        if ($request->hasFile('photo')) {
            // Hapus foto lama supaya penyimpanan tidak penuh
            if ($menu->photo) {
                Storage::disk('public')->delete($menu->photo);
            }
            $data['photo'] = $request->file('photo')->store('menus', 'public');
        } elseif ($request->boolean('hapus_foto') && $menu->photo) {
            Storage::disk('public')->delete($menu->photo);
            $data['photo'] = null;
        } else {
            unset($data['photo']);
        }

        $menu->update($data);

        return redirect()->route('owner.menus.index')
            ->with('status', "Menu \"{$menu->name}\" berhasil diperbarui.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        // Menu yang sudah pernah dipesan tidak boleh dihapus, supaya riwayat & laporan tetap utuh
        if ($menu->orderItems()->exists()) {
            return back()->with('error', "Menu \"{$menu->name}\" sudah pernah dipesan, jadi tidak bisa dihapus. Nonaktifkan saja supaya tidak tampil lagi.");
        }

        if ($menu->photo) {
            Storage::disk('public')->delete($menu->photo);
        }
        $menu->delete();

        return back()->with('status', "Menu \"{$menu->name}\" berhasil dihapus.");
    }

    // Tombol cepat aktif / nonaktif
    public function toggle(Menu $menu): RedirectResponse
    {
        $menu->update(['is_active' => ! $menu->is_active]);

        return back()->with('status', "Menu \"{$menu->name}\" sekarang " . ($menu->is_active ? 'aktif' : 'nonaktif') . '.');
    }
}
