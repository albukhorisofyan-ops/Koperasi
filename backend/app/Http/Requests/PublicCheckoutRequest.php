<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PublicCheckoutRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:5'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:5'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Daftar item harus diisi.',
            'items.array' => 'Format item tidak valid.',
            'items.min' => 'Keranjang belanja minimal berisi 1 item.',
            'items.max' => 'Keranjang belanja maksimal berisi 5 jenis barang.',
            'items.*.product_id.required' => 'ID barang harus diisi.',
            'items.*.product_id.integer' => 'ID barang harus berupa bilangan bulat.',
            'items.*.product_id.exists' => 'Barang tidak ditemukan.',
            'items.*.product_id.distinct' => 'ID barang tidak boleh ganda.',
            'items.*.quantity.required' => 'Jumlah beli harus diisi.',
            'items.*.quantity.integer' => 'Jumlah beli harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah beli minimal 1.',
            'items.*.quantity.max' => 'Jumlah beli maksimal 5.',
        ];
    }
}
