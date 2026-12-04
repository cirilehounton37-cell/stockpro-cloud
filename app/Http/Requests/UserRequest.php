<?php

namespace App\Http\Requests;

use App\Support\TenantContext;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // l'accès est déjà limité à l'admin par la route
    }

    public function rules(): array
    {
        $user = $this->route('user'); // null à la création
        $companyId = TenantContext::id();

        return [
            'name'     => ['required', 'string', 'max:255'],
            'email'    => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', 'string', 'min:8', 'confirmed'],
            'role'     => ['required', Rule::exists('roles', 'name')->where('company_id', $companyId)],
        ];
    }
}