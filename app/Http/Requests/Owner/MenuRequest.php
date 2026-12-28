<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MenuRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'owner';
    }

    public function rules(): array
    {
        // Saat edit, nama boleh sama dengan nama menu itu sendiri
        $menuId = $this->route('menu')?->id;

        return [
            'category_id' => ['required', 'exists:categories,id'],
            'name' => ['required', 'string', 'max:100', Rule::unique('menus', 'name')->ignore($menuId)],
            'price' => ['required', 'integer', 'min:500', 'max:1000000'],
            'description' => ['nullable', 'string', 'max:500'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_active' => ['boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'category_id.required' => 'Pilih kategori menu.',
            'category_id.exists' => 'Kategori tidak ditemukan.',
            'name.required' => 'Nama menu wajib diisi.',
            'name.max' => 'Nama menu maksimal 100 karakter.',
            'name.unique' => 'Nama menu ini sudah ada di histori menu.',
            'price.required' => 'Harga wajib diisi.',
            'price.integer' => 'Harga harus berupa angka tanpa titik/koma. Contoh: 18000',
            'price.min' => 'Harga minimal Rp 500.',
            'price.max' => 'Harga maksimal Rp 1.000.000.',
            'description.max' => 'Deskripsi maksimal 500 karakter.',
            'photo.image' => 'File harus berupa gambar.',
            'photo.mimes' => 'Foto harus berformat JPG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 2 MB.',
        ];
    }
}
