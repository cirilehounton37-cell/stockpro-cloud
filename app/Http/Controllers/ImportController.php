<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Services\ExcelImportService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ImportController extends Controller
{
    public function __construct(
        private readonly ExcelImportService $excelImportService,
    ) {}

    public function index(): View
    {
        return view('imports.index');
    }

    public function downloadClientTemplate(): BinaryFileResponse
    {
        $export = new ArrayReportExport(
            ['nom', 'telephone', 'email', 'adresse'],
            [
                ['Établissements Kossi', '+229 01 97 00 11', 'kossi@exemple.bj', 'Cotonou, Akpakpa'],
                ['Boutique Sènan', '+229 01 96 22 33', '', 'Porto-Novo, Ouando'],
            ],
            'Clients'
        );

        return Excel::download($export, 'modele-import-clients.xlsx');
    }

    public function downloadSaleTemplate(): BinaryFileResponse
    {
        $export = new ArrayReportExport(
            [
                'date',
                'numero_facture',
                'client',
                'telephone_client',
                'produit',
                'quantite',
                'prix_unitaire',
                'remise',
                'montant_total',
                'montant_paye',
                'mode_paiement',
            ],
            [
                ['04/12/2026', 'IMP-2026-001', 'Établissements Kossi', '+229 01 97 00 11', 'Riz Parfumé 25kg', 2, 14500, 0, 29000, 29000, 'Espèces'],
                ['04/12/2026', 'IMP-2026-002', 'Boutique Sènan', '+229 01 96 22 33', 'Huile Végétale 5L', 3, 6500, 500, 19000, 10000, 'Mobile Money'],
            ],
            'Ventes'
        );

        return Excel::download($export, 'modele-import-ventes.xlsx');
    }

    public function downloadProductTemplate(): BinaryFileResponse
    {
        $export = new ArrayReportExport(
            ['designation', 'marque', 'categorie', 'reference', 'code_barres', 'prix_achat', 'prix_vente', 'stock', 'seuil_alerte', 'unite'],
            [
                ['Riz Parfumé 25kg', 'Gino', 'Alimentaire', 'RIZ-25', '618110001001', 12500, 15000, 40, 5, 'sac'],
                ['Clé USB 64Go', 'SanDisk', 'Informatique', 'USB-64', '618110001002', 3500, 5500, 25, 4, 'pcs'],
            ],
            'Produits'
        );

        return Excel::download($export, 'modele-import-produits.xlsx');
    }

    public function importProducts(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'Veuillez sélectionner un fichier Excel ou CSV.',
            'file.mimes'    => 'Formats acceptés : .xlsx, .xls ou .csv.',
        ]);

        try {
            $result = $this->excelImportService->importProducts($request->file('file'), $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', "Erreur lors de la lecture du fichier produits : {$e->getMessage()}");
        }

        $message = "Import produits terminé : {$result['created']} créé(s), {$result['updated']} mis à jour, {$result['skipped']} ignoré(s).";

        return redirect()->route('imports.index')
            ->with('success', $message)
            ->with('import_errors', $result['errors']);
    }

    public function importClients(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'file.required' => 'Veuillez sélectionner un fichier Excel ou CSV.',
            'file.mimes'    => 'Formats acceptés : .xlsx, .xls ou .csv.',
        ]);

        try {
            $result = $this->excelImportService->importClients($request->file('file'), $request->user());
        } catch (\Throwable $e) {
            return back()->with('error', "Erreur lors de la lecture du fichier clients : {$e->getMessage()}");
        }

        $message = "Import clients terminé : {$result['created']} créé(s), {$result['updated']} mis à jour, {$result['skipped']} ignoré(s).";

        return redirect()->route('imports.index')
            ->with('success', $message)
            ->with('import_errors', $result['errors']);
    }

    public function importSales(Request $request): RedirectResponse
    {
        $request->validate([
            'file'                    => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'deduct_stock'            => ['nullable', 'boolean'],
            'create_missing_products' => ['nullable', 'boolean'],
        ], [
            'file.required' => 'Veuillez sélectionner un fichier Excel ou CSV.',
            'file.mimes'    => 'Formats acceptés : .xlsx, .xls ou .csv.',
        ]);

        try {
            $result = $this->excelImportService->importSales(
                $request->file('file'),
                $request->user(),
                $request->boolean('deduct_stock'),
                $request->boolean('create_missing_products', true)
            );
        } catch (\Throwable $e) {
            return back()->with('error', "Erreur lors de la lecture du fichier ventes : {$e->getMessage()}");
        }

        $message = "Import ventes terminé : {$result['sales_created']} vente(s), {$result['items_created']} ligne(s) produit, {$result['clients_created']} client(s) créé(s), {$result['skipped']} ligne(s) ignorée(s).";

        return redirect()->route('imports.index')
            ->with('success', $message)
            ->with('import_errors', $result['errors']);
    }
}
