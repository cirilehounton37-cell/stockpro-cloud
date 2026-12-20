<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Client;
use App\Models\Company;
use App\Models\CustomerDebt;
use App\Models\Expense;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Setting;
use App\Models\StockMovement;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\BackupService;
use App\Services\TenantStorageService;
use App\Support\BusinessSectorCatalog;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SettingController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly TenantStorageService $tenantStorage,
    ) {}

    /**
     * Formulaire complet des paramètres de l'entreprise.
     */
    public function edit(BackupService $backupService): View
    {
        $companyModel = Company::findOrFail(TenantContext::id());
        $companyPrefs = is_array($companyModel->settings) ? $companyModel->settings : [];

        $sector = $companyModel->business_sector ?: 'commerce_general';
        $defaultUnits = BusinessSectorCatalog::suggestedUnitsForSector($sector);
        $units = is_array($companyPrefs['units'] ?? null) && count($companyPrefs['units']) > 0
            ? $companyPrefs['units']
            : $defaultUnits;
        $saleMethods = is_array($companyPrefs['sale_methods'] ?? null)
            ? $companyPrefs['sale_methods']
            : ['comptoir', 'credit_client'];

        $company = [
            'name'                => $this->get('company_name', $companyModel->name ?? 'StockPro Cloud'),
            'business_sector'     => $sector,
            'address'             => $this->get('company_address', $companyModel->address ?? ''),
            'phone'               => $this->get('company_phone', $companyModel->phone ?? ''),
            'email'               => $this->get('company_email', $companyModel->email ?? ''),
            'currency'            => $companyModel->currency ?: 'XOF',
            'invoice_footer'      => $companyModel->invoice_footer ?? 'Merci pour votre confiance !',
            'default_stock_alert' => (int) ($companyModel->default_stock_alert ?? 5),
            'logo_path'           => $companyModel->logo_path,
            'compact_sidebar'     => (bool) ($companyPrefs['compact_sidebar'] ?? false),
            'items_per_page'      => (int) ($companyPrefs['items_per_page'] ?? 20),
            'units'               => $units,
            'sale_methods'        => $saleMethods,
        ];

        $sectors = BusinessSectorCatalog::SECTORS;
        $availableSaleMethods = BusinessSectorCatalog::SALE_METHODS;
        $paymentMethods = PaymentMethod::orderBy('sort_order')->orderBy('id')->get();
        $snapshots = $backupService->listSnapshots($companyModel);
        $mediaDisk = $this->tenantStorage->mediaDiskName();
        $backupDisk = $this->tenantStorage->backupDiskName();

        return view('settings.edit', compact(
            'company',
            'companyModel',
            'paymentMethods',
            'sectors',
            'availableSaleMethods',
            'snapshots',
            'mediaDisk',
            'backupDisk'
        ));
    }

    /**
     * Enregistre les paramètres de l'entreprise, le logo et les préférences d'affichage.
     */
    public function update(Request $request): RedirectResponse
    {
        $companyModel = Company::findOrFail(TenantContext::id());

        $data = $request->validate([
            'company_name'           => ['required', 'string', 'max:100'],
            'business_sector'        => ['nullable', 'string', 'in:' . implode(',', array_keys(BusinessSectorCatalog::SECTORS))],
            'company_address'        => ['nullable', 'string', 'max:255'],
            'company_phone'          => ['nullable', 'string', 'max:50'],
            'company_email'          => ['nullable', 'email', 'max:120'],
            'currency'               => ['required', 'string', 'in:XOF,EUR,USD'],
            'invoice_footer'         => ['nullable', 'string', 'max:255'],
            'default_stock_alert'    => ['required', 'integer', 'min:0', 'max:10000'],
            'logo'                   => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_logo'            => ['nullable', 'boolean'],
            'compact_sidebar'        => ['nullable', 'boolean'],
            'items_per_page'         => ['required', 'integer', 'in:10,20,30,50,100'],
            'units_list'             => ['nullable', 'string', 'max:500'],
            'sale_methods'           => ['nullable', 'array'],
            'sale_methods.*'         => ['string', 'in:' . implode(',', array_keys(BusinessSectorCatalog::SALE_METHODS))],
            'seed_sector_categories' => ['nullable', 'boolean'],
        ]);

        $logoPath = $companyModel->logo_path;

        if ($request->boolean('remove_logo') && $logoPath) {
            $this->tenantStorage->deleteMedia($logoPath);
            $logoPath = null;
        }

        if ($request->hasFile('logo')) {
            if ($logoPath) {
                $this->tenantStorage->deleteMedia($logoPath);
            }
            $logoPath = $this->tenantStorage->storeUploadedFile($request->file('logo'), 'logos', $companyModel->id);
        }

        $sector = $data['business_sector'] ?? ($companyModel->business_sector ?: 'commerce_general');
        $parsedUnits = collect(explode(',', (string) ($data['units_list'] ?? '')))
            ->map(fn ($u) => trim($u))
            ->filter()
            ->unique()
            ->values()
            ->all();
        if (empty($parsedUnits)) {
            $parsedUnits = BusinessSectorCatalog::suggestedUnitsForSector($sector);
        }

        $existingSettings = is_array($companyModel->settings) ? $companyModel->settings : [];
        $updatedPrefs = array_merge($existingSettings, [
            'compact_sidebar' => $request->boolean('compact_sidebar'),
            'items_per_page'  => (int) $data['items_per_page'],
            'units'           => $parsedUnits,
            'sale_methods'    => $data['sale_methods'] ?? ['comptoir'],
        ]);

        $companyModel->update([
            'name'                => $data['company_name'],
            'business_sector'     => $sector,
            'address'             => $data['company_address'] ?? null,
            'phone'               => $data['company_phone'] ?? null,
            'email'               => $data['company_email'] ?? null,
            'currency'            => $data['currency'],
            'invoice_footer'      => ($data['invoice_footer'] ?? null) ?: ($companyModel->invoice_footer ?: 'Merci pour votre confiance !'),
            'default_stock_alert' => (int) $data['default_stock_alert'],
            'logo_path'           => $logoPath,
            'settings'            => $updatedPrefs,
        ]);

        if ($request->boolean('seed_sector_categories')) {
            foreach (BusinessSectorCatalog::suggestedCategoriesForSector($sector) as $catName) {
                $slug = Str::slug(Str::ascii($catName)) ?: 'cat';
                Category::firstOrCreate(['slug' => $slug], ['name' => $catName]);
            }
        }

        $settingValues = [
            'company_name'    => $data['company_name'],
            'company_address' => $data['company_address'] ?? '',
            'company_phone'   => $data['company_phone'] ?? '',
            'company_email'   => $data['company_email'] ?? '',
        ];

        foreach ($settingValues as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => json_encode(['value' => $value])]
            );
        }

        $this->auditService->log(
            'settings.updated',
            "Mise à jour des paramètres de l'entreprise {$companyModel->name}",
            $companyModel,
            [
                'currency'            => $companyModel->currency,
                'default_stock_alert' => $companyModel->default_stock_alert,
                'has_logo'            => (bool) $logoPath,
            ]
        );

        return redirect()->route('settings.edit')->with('success', 'Paramètres de l\'entreprise enregistrés.');
    }

    /**
     * Ajoute un moyen de paiement personnalisé pour l'entreprise.
     */
    public function storePaymentMethod(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'       => ['required', 'string', 'max:60'],
            'is_default' => ['nullable', 'boolean'],
        ]);

        $baseCode = Str::slug($data['name'], '_') ?: 'mode';
        $code = $baseCode;
        $suffix = 1;
        while (PaymentMethod::where('code', $code)->exists()) {
            $suffix++;
            $code = "{$baseCode}_{$suffix}";
        }

        $isDefault = $request->boolean('is_default');
        if ($isDefault) {
            PaymentMethod::query()->update(['is_default' => false]);
        }

        $maxOrder = (int) (PaymentMethod::max('sort_order') ?? 0);

        $method = PaymentMethod::create([
            'code'       => $code,
            'name'       => trim($data['name']),
            'is_active'  => true,
            'is_default' => $isDefault,
            'sort_order' => $maxOrder + 1,
        ]);

        $this->auditService->log(
            'payment_method.created',
            "Ajout du moyen de paiement {$method->name}",
            $method
        );

        return redirect()->route('settings.edit')->with('success', "Moyen de paiement « {$method->name} » ajouté.");
    }

    /**
     * Active ou désactive un moyen de paiement.
     */
    public function togglePaymentMethod(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->is_active) {
            $activeCount = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->count();
            if ($paymentMethod->code !== 'credit' && $activeCount <= 1) {
                return back()->with('error', 'Au moins un moyen de paiement actif (hors crédit) doit rester activé.');
            }
        }

        $paymentMethod->update([
            'is_active'  => !$paymentMethod->is_active,
            'is_default' => $paymentMethod->is_active ? false : $paymentMethod->is_default,
        ]);

        $this->auditService->log(
            'payment_method.toggled',
            ($paymentMethod->is_active ? 'Activation' : 'Désactivation') . " du moyen de paiement {$paymentMethod->name}",
            $paymentMethod
        );

        return redirect()->route('settings.edit')->with('success', "Statut du moyen de paiement « {$paymentMethod->name} » mis à jour.");
    }

    /**
     * Définit un moyen de paiement comme valeur par défaut.
     */
    public function setDefaultPaymentMethod(PaymentMethod $paymentMethod): RedirectResponse
    {
        PaymentMethod::query()->update(['is_default' => false]);
        $paymentMethod->update([
            'is_active'  => true,
            'is_default' => true,
        ]);

        $this->auditService->log(
            'payment_method.default_changed',
            "Moyen de paiement par défaut défini sur {$paymentMethod->name}",
            $paymentMethod
        );

        return redirect()->route('settings.edit')->with('success', "« {$paymentMethod->name} » est désormais le moyen de paiement par défaut.");
    }

    /**
     * Exporte une sauvegarde JSON strictement limitée aux données de l'entreprise active.
     */
    public function backup(BackupService $backupService): StreamedResponse
    {
        $company = Company::findOrFail(TenantContext::id());
        $payload = $backupService->exportPayload($company);

        $this->auditService->log(
            'settings.backup_downloaded',
            "Téléchargement de la sauvegarde JSON pour {$company->name}",
            $company
        );

        $filename = 'backup-' . ($company->slug ?: 'entreprise') . '-' . now()->format('Ymd-His') . '.json';

        return response()->streamDownload(function () use ($payload): void {
            echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, $filename, [
            'Content-Type' => 'application/json; charset=UTF-8',
        ]);
    }

    /**
     * Restaure une sauvegarde JSON complète dans l'espace de l'entreprise active (strictement isolé).
     */
    public function restore(Request $request, BackupService $backupService): RedirectResponse
    {
        $request->validate([
            'backup_file' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
        ]);

        $raw = file_get_contents($request->file('backup_file')->getRealPath());
        $data = json_decode((string) $raw, true);

        if (!is_array($data) || ($data['platform'] ?? '') !== 'STOCKPRO CLOUD') {
            return back()->with('error', 'Fichier de sauvegarde JSON invalide.');
        }

        $company = Company::findOrFail(TenantContext::id());
        $restoredCounts = $backupService->restorePayload($company, $data);

        $this->auditService->log(
            'settings.backup_restored',
            "Restauration de sauvegarde JSON pour {$company->name}",
            $company,
            $restoredCounts
        );

        return redirect()->route('settings.edit')->with(
            'success',
            "Sauvegarde restaurée ({$restoredCounts['categories']} catégories, {$restoredCounts['products']} produits, {$restoredCounts['clients']} clients, {$restoredCounts['suppliers']} fournisseurs, {$restoredCounts['sales']} ventes, {$restoredCounts['purchases']} achats, {$restoredCounts['expenses']} dépenses)."
        );
    }

    /**
     * Crée immédiatement un point de sauvegarde cloud pour l'entreprise active.
     */
    public function createSnapshot(BackupService $backupService): RedirectResponse
    {
        $company = Company::findOrFail(TenantContext::id());

        try {
            $path = $backupService->storeSnapshot($company);
        } catch (\Throwable $e) {
            return back()->with('error', 'Impossible d\'enregistrer le point de sauvegarde : ' . $e->getMessage());
        }

        $this->auditService->log(
            'settings.snapshot_created',
            "Point de sauvegarde créé : " . basename($path),
            $company
        );

        return redirect()->route('settings.edit')->with('success', 'Point de sauvegarde enregistré dans le stockage persistant.');
    }

    /**
     * Télécharge un snapshot stocké appartenant strictement à l'entreprise active.
     */
    public function downloadSnapshot(string $filename, BackupService $backupService): Response
    {
        $company = Company::findOrFail(TenantContext::id());
        $content = $backupService->readSnapshot($company, $filename);

        if ($content === null) {
            abort(404, 'Sauvegarde introuvable pour cette entreprise.');
        }

        $this->auditService->log(
            'settings.snapshot_downloaded',
            "Téléchargement du snapshot {$filename}",
            $company
        );

        return response($content, 200, [
            'Content-Type'        => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . basename($filename) . '"',
        ]);
    }

    /**
     * Restaure directement un snapshot stocké de l'entreprise active.
     */
    public function restoreSnapshot(string $filename, BackupService $backupService): RedirectResponse
    {
        $company = Company::findOrFail(TenantContext::id());
        $raw = $backupService->readSnapshot($company, $filename);

        if ($raw === null) {
            abort(404, 'Sauvegarde introuvable pour cette entreprise.');
        }

        $data = json_decode($raw, true);
        if (! is_array($data) || ($data['platform'] ?? '') !== 'STOCKPRO CLOUD') {
            return back()->with('error', 'Fichier de sauvegarde JSON invalide.');
        }

        $restoredCounts = $backupService->restorePayload($company, $data);

        $this->auditService->log(
            'settings.snapshot_restored',
            "Restauration depuis snapshot cloud {$filename}",
            $company,
            $restoredCounts
        );

        return redirect()->route('settings.edit')->with(
            'success',
            "Snapshot « {$filename} » restauré ({$restoredCounts['products']} produits, {$restoredCounts['sales']} ventes, {$restoredCounts['purchases']} achats)."
        );
    }

    /**
     * Supprime un snapshot stocké de l'entreprise active.
     */
    public function deleteSnapshot(string $filename, BackupService $backupService): RedirectResponse
    {
        $company = Company::findOrFail(TenantContext::id());

        if (! $backupService->deleteSnapshot($company, $filename)) {
            abort(404, 'Sauvegarde introuvable pour cette entreprise.');
        }

        $this->auditService->log(
            'settings.snapshot_deleted',
            "Suppression du snapshot {$filename}",
            $company
        );

        return redirect()->route('settings.edit')->with('success', 'Point de sauvegarde supprimé.');
    }

    /**
     * Lit un paramètre (stocké en JSON dans la table settings).
     */
    private function get(string $key, string $default = ''): string
    {
        $raw = Setting::where('key', $key)->value('value');

        if (is_string($raw)) {
            $raw = json_decode($raw, true);
        }

        return (string) (is_array($raw) ? ($raw['value'] ?? $default) : $default);
    }
}
