<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isOwner();
    }

    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:30', Rule::unique('products', 'sku')->ignore($this->route('id'))],
            'name' => 'required|string|max:120',
            'category' => 'required|in:Jerseys,Streetwear,Accessories',
            'price' => 'required|numeric|min:10000',
            'stock' => 'required|integer|min:0',
            'badge' => 'nullable|string|max:30',
            'color_hex' => 'required|string|max:20',
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string|max:500',
        ];
    }

    public function messages(): array
    {
        return [
            'sku.required' => 'SKU produk wajib diisi.',
            'sku.unique' => 'SKU produk sudah digunakan.',
            'sku.max' => 'SKU produk maksimal 30 karakter.',
            'name.required' => 'Nama produk wajib diisi.',
            'name.max' => 'Nama produk maksimal 120 karakter.',
            'category.required' => 'Kategori produk wajib dipilih.',
            'category.in' => 'Kategori produk tidak valid.',
            'price.required' => 'Harga produk wajib diisi.',
            'price.numeric' => 'Harga produk harus berupa angka.',
            'price.min' => 'Harga produk minimal Rp 10.000.',
            'stock.required' => 'Stok produk wajib diisi.',
            'stock.integer' => 'Stok produk harus berupa bilangan bulat.',
            'stock.min' => 'Stok produk tidak boleh kurang dari 0.',
            'image.image' => 'File foto produk harus berupa gambar.',
            'image.mimes' => 'Format foto produk harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto produk maksimal 2 MB.',
            'description.max' => 'Deskripsi produk maksimal 500 karakter.',
        ];
    }
}
