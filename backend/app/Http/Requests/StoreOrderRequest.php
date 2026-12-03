<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreOrderRequest extends FormRequest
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
            'customer_name' => ['required', 'string', 'max:255'],
            'customer_phone' => ['required', 'string', 'regex:/^[0-9]{10,15}$/'],
            'items' => ['required', 'array', 'min:1', 'max:5'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:10'],
        ];
    }

    /**
     * Validate aggregate quantity per product across duplicate rows.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            $items = $this->input('items');
            if (!is_array($items)) {
                return;
            }

            $grouped = [];
            foreach ($items as $item) {
                if (!is_array($item)) {
                    continue;
                }
                if (!isset($item['product_id'], $item['quantity']) || !is_numeric($item['quantity'])) {
                    continue;
                }
                $productId = (int) $item['product_id'];
                $grouped[$productId] = ($grouped[$productId] ?? 0) + (int) $item['quantity'];
            }

            foreach ($grouped as $qty) {
                if ($qty > 10) {
                    $validator->errors()->add('items', 'Maksimal 10 pcs per jenis barang dalam satu pesanan.');
                    break;
                }
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'customer_name.required' => 'Nama pemesan harus diisi.',
            'customer_name.string' => 'Nama pemesan tidak valid.',
            'customer_name.max' => 'Nama pemesan maksimal 255 karakter.',
            'customer_phone.required' => 'Nomor WhatsApp harus diisi.',
            'customer_phone.string' => 'Nomor WhatsApp tidak valid.',
            'customer_phone.regex' => 'Nomor WhatsApp harus berupa 10 sampai 15 digit angka.',
            'items.required' => 'Daftar barang pesanan harus diisi.',
            'items.array' => 'Format item pesanan tidak valid.',
            'items.min' => 'Pesanan minimal berisi 1 barang.',
            'items.max' => 'Pesanan maksimal berisi 5 jenis barang.',
            'items.*.product_id.required' => 'Product ID harus diisi.',
            'items.*.product_id.integer' => 'Product ID harus berupa bilangan bulat.',
            'items.*.quantity.required' => 'Jumlah barang harus diisi.',
            'items.*.quantity.integer' => 'Jumlah barang harus berupa bilangan bulat.',
            'items.*.quantity.min' => 'Jumlah barang minimal 1.',
            'items.*.quantity.max' => 'Jumlah barang maksimal 10 pcs per barang.',
        ];
    }
}
