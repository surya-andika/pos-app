<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $productId = $this->route('product')?->id;

        return [
            'sku'         => ['nullable', 'string', 'max:50', Rule::unique('products', 'sku')->ignore($productId)],
            'name'        => ['required', 'string', 'max:150'],
            'description' => ['nullable', 'string', 'max:500'],
            'category'    => ['nullable', 'string', 'max:50'],
            'price'       => ['required', 'numeric', 'min:0'],
            'cost_price'  => ['nullable', 'numeric', 'min:0'],
            'unit'        => ['required', 'string', 'max:20'],
            'unit_type'   => ['required', Rule::in(['integer', 'decimal'])],
            'stock'       => ['required', 'numeric', 'min:0'],
            // Stok saat formulir ubah dibuka, untuk tahu apakah admin memang mengganti angkanya.
            'stock_awal'  => [Rule::requiredIf($productId !== null), 'numeric'],
            'min_stock'   => ['required', 'numeric', 'min:0'],
            'is_active'   => ['nullable', 'boolean'],
            'image'       => ['nullable', 'image', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'  => 'Nama produk wajib diisi.',
            'price.required' => 'Harga jual wajib diisi.',
            'sku.unique'     => 'SKU/kode barang ini sudah dipakai produk lain.',
        ];
    }
}
