<?php

namespace App\Services;

use App\Models\Company;
use App\Models\PaymentMethod;
use App\Models\Setting;
use App\Support\TenantContext;
use Illuminate\Support\Facades\Storage;

/**
 * Prépare les métadonnées d'entreprise (logo base64, coordonnées, mentions)
 * et libellés pour la génération des documents PDF.
 */
class DocumentService
{
    public function companyHeader(): array
    {
        $company = Company::find(TenantContext::id());

        $name = $this->setting('company_name', 'value', $company?->name ?? 'STOCKPRO CLOUD');
        $address = $this->setting('company_address', 'value', $company?->address ?? '');
        $phone = $this->setting('company_phone', 'value', $company?->phone ?? '');
        $email = $this->setting('company_email', 'value', $company?->email ?? '');
        $footer = $company?->invoice_footer ?: 'Merci pour votre confiance !';

        $logoDataUri = null;
        if ($company?->logo_path && Storage::disk('public')->exists($company->logo_path)) {
            $bytes = Storage::disk('public')->get($company->logo_path);
            $ext = strtolower(pathinfo($company->logo_path, PATHINFO_EXTENSION)) ?: 'png';
            $mime = $ext === 'jpg' ? 'jpeg' : $ext;
            $logoDataUri = 'data:image/' . $mime . ';base64,' . base64_encode($bytes);
        }

        return [
            'name'         => $name,
            'address'      => $address,
            'phone'        => $phone,
            'email'        => $email,
            'footer'       => $footer,
            'currency'     => $company?->currency ?? 'XOF',
            'logo_data_uri' => $logoDataUri,
        ];
    }

    public function methodLabels(): array
    {
        return array_merge([
            'cash'          => 'Espèces',
            'mobile_money'  => 'Mobile Money',
            'mtn_momo'      => 'MTN Mobile Money',
            'moov_money'    => 'Moov Money',
            'celtiis'       => 'Celtiis',
            'bank_transfer' => 'Virement bancaire',
            'credit'        => 'Crédit',
        ], PaymentMethod::pluck('name', 'code')->all());
    }

    private function setting(string $key, string $field, string $default = ''): string
    {
        $raw = Setting::where('key', $key)->value('value');
        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return (string) (is_array($raw) ? ($raw[$field] ?? $default) : ($raw ?? $default));
    }
}
