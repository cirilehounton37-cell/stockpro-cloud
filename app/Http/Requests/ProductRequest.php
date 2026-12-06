<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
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
        $productId = $this->route('product')?->id ?? null;
        $companyId = TenantContext::id();

        return [
            'designation' => ['required', 'string', 'max:255'],
            'brand'       => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string'],
            'reference'   => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'reference')->where('company_id', $companyId)->ignore($productId),
            ],
            'barcode'     => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('products', 'barcode')->where('company_id', $companyId)->ignore($productId),
            ],
            'category_id'    => ['required', Rule::exists('categories', 'id')->where('company_id', $companyId)],
            'supplier_id'    => ['nullable', Rule::exists('suppliers', 'id')->where('company_id', $companyId)],
            'photo'          => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'purchase_price' => ['required', 'integer', 'min:0'],
            'sale_price'     => ['required', 'integer', 'min:0'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'stock_alert'    => ['required', 'integer', 'min:0'],
            'unit'           => ['required', 'string', 'max:50'],
        ];
    }
}
