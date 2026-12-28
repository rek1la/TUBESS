<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    private const PESAN = [
        'name.required' => 'Nama kategori wajib diisi.',
        'name.max' => 'Nama kategori maksimal 50 karakter.',
        'name.unique' => 'Kategori dengan nama ini sudah ada.',
    ];

    // Daftar kategori + form tambah di halaman yang sama
    public function index(): View
    {
        return view('owner.categories.index', [
            'categories' => Category::withCount('menus')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', 'unique:categories,name'],
        ], self::PESAN);

        Category::create($data);

        return back()->with('status', "Kategori \"{$data['name']}\" berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        return view('owner.categories.edit', ['category' => $category]);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::unique('categories', 'name')->ignore($category->id)],
        ], self::PESAN);

        $category->update($data);

        return redirect()->route('owner.categories.index')
            ->with('status', "Kategori berhasil diubah menjadi \"{$category->name}\".");
    }

    public function destroy(Category $category): RedirectResponse
    {
        // Kategori yang masih punya menu tidak boleh dihapus
        $jumlahMenu = $category->menus()->count();
        if ($jumlahMenu > 0) {
            return back()->with('error', "Kategori \"{$category->name}\" masih dipakai {$jumlahMenu} menu. Pindahkan menunya ke kategori lain dulu.");
        }

        $category->delete();

        return back()->with('status', "Kategori \"{$category->name}\" berhasil dihapus.");
    }
}
