<?php

namespace App\Http\Requests;

use App\Services\BarcodeService;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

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
            'barcode_type'         => ['nullable', 'string', 'in:' . implode(',', array_keys(BarcodeService::FORMATS))],
            'category_id'          => ['required', Rule::exists('categories', 'id')->where('company_id', $companyId)],
            'subcategory'          => ['nullable', 'string', 'max:100'],
            'supplier_id'          => ['nullable', Rule::exists('suppliers', 'id')->where('company_id', $companyId)],
            'store_id'             => ['nullable', Rule::exists('stores', 'id')->where('company_id', $companyId)],
            'photo'                => ['nullable', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
            'remove_photo'         => ['nullable', 'boolean'],
            'purchase_price'       => ['required', 'integer', 'min:0'],
            'sale_price'           => ['required', 'integer', 'min:0'],
            'promo_price'          => ['nullable', 'integer', 'min:0'],
            'stock_quantity'       => ['required', 'integer', 'min:0'],
            'stock_alert'          => ['required', 'integer', 'min:0'],
            'unit'                 => ['required', 'string', 'max:50'],
            'secondary_unit'       => ['nullable', 'string', 'max:50'],
            'unit_conversion_rate' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'warranty_months'      => ['nullable', 'integer', 'min:0', 'max:120'],
            'purchase_date'        => ['nullable', 'date'],
            'expiry_date'          => ['nullable', 'date'],
            'secondary_unit_price' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $barcode = trim((string) $this->input('barcode', ''));
                if ($barcode === '') {
                    return;
                }
                $check = app(BarcodeService::class)->validateAndDetect(
                    $barcode,
                    $this->input('barcode_type')
                );
                if (! $check['valid']) {
                    $validator->errors()->add('barcode', $check['message'] ?? 'Code-barres invalide.');
                }
            },
        ];
    }
}
