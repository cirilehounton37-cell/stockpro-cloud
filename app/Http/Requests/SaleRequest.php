<?php

namespace App\Http\Requests;

use App\Models\PaymentMethod;
use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $companyId = TenantContext::id();
        $activeCodes = PaymentMethod::where('is_active', true)->pluck('code')->all();
        $allowedMethods = array_values(array_unique(array_merge(
            ['especes', 'cash', 'mobile_money', 'mtn_momo', 'moov_money', 'celtiis', 'virement', 'bank_transfer', 'credit'],
            $activeCodes
        )));

        return [
            'idempotency_key'    => ['nullable', 'string', 'max:100'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.discount'   => ['nullable', 'integer', 'min:0'],

            'global_discount'       => ['nullable', 'integer', 'min:0'],
            'payment_method'        => ['required', Rule::in($allowedMethods)],
            'amount_paid'           => ['required', 'integer', 'min:0'],
            'amount_tendered'       => ['nullable', 'integer', 'min:0'],
            'due_date'              => ['nullable', 'date'],
            'transaction_reference' => ['nullable', 'string', 'max:255'],

            'client_id' => [
                Rule::requiredIf(fn () => $this->input('payment_method') === 'credit'),
                'nullable',
                Rule::exists('clients', 'id')->where('company_id', $companyId),
            ],
        ];
    }
}
