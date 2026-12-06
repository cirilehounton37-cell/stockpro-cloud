<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Client;
use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

class ExcelImportService
{
    public function __construct(
        private readonly StockService $stockService,
    ) {}

    /**
     * Importe une liste de clients depuis un fichier Excel (.xlsx, .xls, .csv).
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importClients(UploadedFile $file, User $user): array
    {
        $rows = $this->readRows($file);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, &$created, &$updated, &$skipped, &$errors): void {
            foreach ($rows as $rowNumber => $row) {
                $name = $this->firstFilled($row, ['nom', 'client', 'nom_client', 'raison_sociale', 'name', 'full_name', 'nom_complet']);
                $phone = $this->firstFilled($row, ['telephone', 'tel', 'phone', 'mobile', 'contact', 'numero', 'whatsapp']);
                $email = $this->firstFilled($row, ['email', 'e_mail', 'mail', 'courriel']);
                $address = $this->firstFilled($row, ['adresse', 'address', 'quartier', 'ville', 'localisation']);

                if ($name === '') {
                    $skipped++;
                    $errors[] = "Ligne {$rowNumber} : nom du client manquant.";
                    continue;
                }

                $existing = null;
                if ($phone !== '') {
                    $existing = Client::where('phone', $phone)->first();
                }
                if (!$existing) {
                    $existing = Client::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                }

                if ($existing) {
                    $updates = [];
                    if ($phone !== '' && empty($existing->phone)) {
                        $updates['phone'] = $phone;
                    }
                    if ($email !== '' && empty($existing->email)) {
                        $updates['email'] = $email;
                    }
                    if ($address !== '' && empty($existing->address)) {
                        $updates['address'] = $address;
                    }

                    if (!empty($updates)) {
                        $existing->update($updates);
                        $updated++;
                    } else {
                        $skipped++;
                    }
                    continue;
                }

                Client::create([
                    'name'    => $name,
                    'phone'   => $phone !== '' ? $phone : null,
                    'email'   => $email !== '' ? $email : null,
                    'address' => $address !== '' ? $address : null,
                ]);
                $created++;
            }
        });

        AuditService::log(
            'import.clients',
            "Import Excel clients : {$created} créés, {$updated} mis à jour, {$skipped} ignorés",
            null,
            compact('created', 'updated', 'skipped'),
            $user->company_id,
            $user->id
        );

        return compact('created', 'updated', 'skipped', 'errors');
    }

    /**
     * Importe un catalogue de produits depuis un fichier Excel (.xlsx, .xls, .csv).
     *
     * @return array{created: int, updated: int, skipped: int, errors: array<int, string>}
     */
    public function importProducts(UploadedFile $file, User $user): array
    {
        $rows = $this->readRows($file);

        $created = 0;
        $updated = 0;
        $skipped = 0;
        $errors = [];

        DB::transaction(function () use ($rows, &$created, &$updated, &$skipped, &$errors): void {
            $defaultCategory = null;

            foreach ($rows as $rowNumber => $row) {
                $designation = $this->firstFilled($row, ['designation', 'produit', 'nom', 'article', 'product', 'libelle']);
                if ($designation === '') {
                    $skipped++;
                    $errors[] = "Ligne {$rowNumber} : désignation du produit manquante.";
                    continue;
                }

                $brand = $this->firstFilled($row, ['marque', 'brand']);
                $categoryName = $this->firstFilled($row, ['categorie', 'category', 'famille']);
                $reference = $this->firstFilled($row, ['reference', 'ref', 'sku']);
                $barcode = $this->firstFilled($row, ['code_barres', 'code_barre', 'barcode', 'ean']);
                $purchasePrice = max(0, $this->parseInt($this->firstFilled($row, ['prix_achat', 'prix_d_achat', 'pa', 'purchase_price']), 0));
                $salePrice = max(0, $this->parseInt($this->firstFilled($row, ['prix_vente', 'prix_de_vente', 'prix', 'pv', 'sale_price']), 0));
                $stockQty = max(0, $this->parseInt($this->firstFilled($row, ['stock', 'quantite', 'qte', 'stock_quantity']), 0));
                $stockAlert = max(0, $this->parseInt($this->firstFilled($row, ['seuil', 'seuil_alerte', 'stock_minimum', 'stock_alert']), 5));
                $unit = $this->firstFilled($row, ['unite', 'unit']) ?: 'pcs';

                if ($categoryName !== '') {
                    $slug = Str::slug(Str::ascii($categoryName)) ?: 'categorie';
                    $category = Category::firstOrCreate(['slug' => $slug], ['name' => $categoryName]);
                } else {
                    $defaultCategory ??= Category::firstOrCreate(
                        ['slug' => 'import-excel'],
                        ['name' => 'Import Excel', 'description' => 'Catégorie par défaut pour les imports']
                    );
                    $category = $defaultCategory;
                }

                $existing = $this->findProduct($reference, $designation);
                if (!$existing && $barcode !== '') {
                    $existing = Product::where('barcode', $barcode)->first();
                }

                if ($existing) {
                    $existing->update([
                        'brand'          => $brand !== '' ? $brand : $existing->brand,
                        'purchase_price' => $purchasePrice > 0 ? $purchasePrice : $existing->purchase_price,
                        'sale_price'     => $salePrice > 0 ? $salePrice : $existing->sale_price,
                        'stock_alert'    => $stockAlert,
                    ]);
                    $updated++;
                    continue;
                }

                $safeRef = $reference !== '' ? $this->uniqueReference($reference) : $this->uniqueReference($designation);
                $safeBarcode = ($barcode !== '' && !Product::withTrashed()->where('barcode', $barcode)->exists()) ? $barcode : null;

                Product::create([
                    'category_id'    => $category->id,
                    'designation'    => $designation,
                    'brand'          => $brand !== '' ? $brand : null,
                    'reference'      => $safeRef,
                    'barcode'        => $safeBarcode,
                    'purchase_price' => $purchasePrice,
                    'sale_price'     => $salePrice,
                    'stock_quantity' => $stockQty,
                    'stock_alert'    => $stockAlert,
                    'unit'           => $unit,
                ]);
                $created++;
            }
        });

        AuditService::log(
            'import.products',
            "Import Excel produits : {$created} créés, {$updated} mis à jour, {$skipped} ignorés",
            null,
            compact('created', 'updated', 'skipped'),
            $user->company_id,
            $user->id
        );

        return compact('created', 'updated', 'skipped', 'errors');
    }

    /**
     * Importe des ventes depuis un fichier Excel (.xlsx, .xls, .csv).
     *
     * @return array{sales_created: int, items_created: int, clients_created: int, skipped: int, errors: array<int, string>}
     */
    public function importSales(
        UploadedFile $file,
        User $user,
        bool $deductStock = false,
        bool $createMissingProducts = true
    ): array {
        $rows = $this->readRows($file);

        $salesCreated = 0;
        $itemsCreated = 0;
        $clientsCreated = 0;
        $skipped = 0;
        $errors = [];

        // Regrouper par numéro de facture si renseigné ; sinon une vente par ligne
        $groups = [];
        foreach ($rows as $rowNumber => $row) {
            $invoiceNo = $this->firstFilled($row, [
                'numero_facture', 'facture', 'n_facture', 'invoice', 'invoice_number', 'reference_facture',
            ]);
            $key = $invoiceNo !== '' ? 'inv:' . mb_strtolower($invoiceNo) : 'row:' . $rowNumber;
            $groups[$key][] = ['line' => $rowNumber, 'data' => $row, 'invoice' => $invoiceNo];
        }

        $methodMap = $this->buildPaymentMethodMap();

        DB::transaction(function () use (
            $groups,
            $user,
            $deductStock,
            $createMissingProducts,
            $methodMap,
            &$salesCreated,
            &$itemsCreated,
            &$clientsCreated,
            &$skipped,
            &$errors
        ): void {
            $fallbackCategory = null;

            foreach ($groups as $groupRows) {
                $first = $groupRows[0]['data'];
                $firstLine = $groupRows[0]['line'];
                $explicitInvoice = $groupRows[0]['invoice'];

                if ($explicitInvoice !== '' && Sale::where('invoice_number', $explicitInvoice)->exists()) {
                    $skipped += count($groupRows);
                    $errors[] = "Ligne {$firstLine} : la facture « {$explicitInvoice} » existe déjà (ignorée).";
                    continue;
                }

                $saleDate = $this->parseDate($this->firstFilled($first, ['date', 'date_vente', 'created_at', 'jour']))
                    ?? Carbon::now();

                $clientName = $this->firstFilled($first, ['client', 'nom_client', 'client_nom', 'acheteur', 'customer']);
                $clientPhone = $this->firstFilled($first, ['telephone_client', 'telephone', 'tel_client', 'tel', 'phone']);
                $client = null;

                if ($clientName !== '' || $clientPhone !== '') {
                    [$client, $wasCreated] = $this->resolveOrCreateClient(
                        $clientName !== '' ? $clientName : ('Client ' . $clientPhone),
                        $clientPhone
                    );
                    if ($wasCreated) {
                        $clientsCreated++;
                    }
                }

                $builtItems = [];
                $grossFromItems = 0;
                $rowFailed = false;

                foreach ($groupRows as $entry) {
                    $r = $entry['data'];
                    $lineNum = $entry['line'];
                    $productName = $this->firstFilled($r, ['produit', 'designation', 'article', 'product', 'libelle', 'nom_produit']);
                    $productRef = $this->firstFilled($r, ['reference', 'sku', 'code_produit', 'ref']);

                    if ($productName === '' && $productRef === '') {
                        continue;
                    }

                    $qty = max(1, $this->parseInt($this->firstFilled($r, ['quantite', 'qte', 'qty', 'nombre']), 1));
                    $unitPriceRaw = $this->firstFilled($r, ['prix_unitaire', 'prix_vente', 'prix', 'pu', 'unit_price']);
                    $lineTotalRaw = $this->firstFilled($r, ['montant_total', 'total', 'montant', 'sous_total', 'subtotal']);
                    $lineDiscount = max(0, $this->parseInt($this->firstFilled($r, ['remise', 'reduction', 'discount']), 0));

                    $unitPrice = $unitPriceRaw !== '' ? max(0, $this->parseInt($unitPriceRaw, 0)) : null;
                    $lineSubtotalInput = $lineTotalRaw !== '' ? max(0, $this->parseInt($lineTotalRaw, 0)) : null;

                    $product = $this->findProduct($productRef, $productName);

                    if (!$product) {
                        if ($deductStock) {
                            $errors[] = "Ligne {$lineNum} : produit « " . ($productName ?: $productRef) . " » introuvable pour déduction de stock.";
                            $rowFailed = true;
                            break;
                        }

                        if (!$createMissingProducts) {
                            $errors[] = "Ligne {$lineNum} : produit « " . ($productName ?: $productRef) . " » introuvable dans le catalogue.";
                            $rowFailed = true;
                            break;
                        }

                        if (!$fallbackCategory) {
                            $fallbackCategory = Category::firstOrCreate(
                                ['slug' => 'import-excel'],
                                ['name' => 'Import Excel', 'description' => 'Produits créés automatiquement lors d\'un import Excel']
                            );
                        }

                        $inferredUnitPrice = $unitPrice ?? ($lineSubtotalInput !== null ? (int) round($lineSubtotalInput / $qty) : 0);
                        $purchasePrice = max(0, $this->parseInt($this->firstFilled($r, ['prix_achat', 'cout_achat', 'pa', 'purchase_price']), 0));

                        $product = Product::create([
                            'category_id'    => $fallbackCategory->id,
                            'designation'    => $productName !== '' ? $productName : $productRef,
                            'reference'      => $this->uniqueReference($productRef !== '' ? $productRef : $productName),
                            'purchase_price' => $purchasePrice,
                            'sale_price'     => $inferredUnitPrice,
                            'stock_quantity' => 0,
                            'stock_alert'    => 5,
                            'unit'           => 'pièce',
                        ]);
                    }

                    $resolvedUnitPrice = $unitPrice ?? (int) $product->sale_price;
                    $subtotal = $lineSubtotalInput ?? max(0, ($resolvedUnitPrice * $qty) - $lineDiscount);

                    if ($deductStock && $product->stock_quantity < $qty) {
                        $errors[] = "Ligne {$lineNum} : stock insuffisant pour {$product->designation} (disponible : {$product->stock_quantity}, demandé : {$qty}).";
                        $rowFailed = true;
                        break;
                    }

                    $grossFromItems += $subtotal;
                    $builtItems[] = [
                        'product'        => $product,
                        'quantity'       => $qty,
                        'unit_price'     => $resolvedUnitPrice,
                        'discount'       => $lineDiscount,
                        'purchase_price' => (int) $product->purchase_price,
                        'subtotal'       => $subtotal,
                    ];
                }

                if ($rowFailed) {
                    $skipped += count($groupRows);
                    continue;
                }

                $explicitTotalRaw = $this->firstFilled($first, ['montant_total', 'total', 'montant', 'total_net', 'net_a_payer', 'total_amount']);
                $globalDiscount = empty($builtItems)
                    ? max(0, $this->parseInt($this->firstFilled($first, ['remise_globale', 'remise', 'reduction', 'discount']), 0))
                    : max(0, $this->parseInt($this->firstFilled($first, ['remise_globale']), 0));

                $totalAmount = !empty($builtItems)
                    ? max(0, $grossFromItems - $globalDiscount)
                    : max(0, $this->parseInt($explicitTotalRaw, 0) - $globalDiscount);

                if ($totalAmount <= 0 && empty($builtItems)) {
                    $skipped += count($groupRows);
                    $errors[] = "Ligne {$firstLine} : montant total ou ligne produit manquant.";
                    continue;
                }

                $paidRaw = $this->firstFilled($first, ['montant_paye', 'paye', 'avance', 'verse', 'amount_paid', 'encaisse']);
                $rawMethod = $this->firstFilled($first, ['mode_paiement', 'paiement', 'methode', 'method', 'moyen_paiement']);
                $method = $this->normalizeMethod($rawMethod, $methodMap);

                if ($paidRaw !== '') {
                    $amountPaid = min($totalAmount, max(0, $this->parseInt($paidRaw, 0)));
                } else {
                    $amountPaid = $method === 'credit' ? 0 : $totalAmount;
                }

                $balanceDue = max(0, $totalAmount - $amountPaid);

                if ($balanceDue > 0 && !$client) {
                    [$client, $wasCreated] = $this->resolveOrCreateClient('Client Import #' . $firstLine, '');
                    if ($wasCreated) {
                        $clientsCreated++;
                    }
                }

                $dueDate = $balanceDue > 0
                    ? $this->parseDate($this->firstFilled($first, ['echeance', 'date_echeance', 'due_date']))?->toDateString()
                    : null;

                $invoiceNumber = $explicitInvoice !== ''
                    ? $explicitInvoice
                    : $this->generateInvoiceNumber($saleDate->format('Y'));

                $sale = Sale::withoutTimestamps(function () use (
                    $invoiceNumber,
                    $totalAmount,
                    $globalDiscount,
                    $amountPaid,
                    $balanceDue,
                    $dueDate,
                    $client,
                    $user,
                    $saleDate
                ): Sale {
                    $model = new Sale([
                        'invoice_number'  => $invoiceNumber,
                        'status'          => 'completed',
                        'total_amount'    => $totalAmount,
                        'global_discount' => $globalDiscount,
                        'amount_paid'     => $amountPaid,
                        'amount_tendered' => $amountPaid,
                        'change_due'      => 0,
                        'balance_due'     => $balanceDue,
                        'due_date'        => $dueDate,
                        'client_id'       => $client?->id,
                        'user_id'         => $user->id,
                    ]);
                    $model->created_at = $saleDate;
                    $model->updated_at = $saleDate;
                    $model->save();

                    return $model;
                });

                foreach ($builtItems as $itemData) {
                    /** @var Product $prod */
                    $prod = $itemData['product'];
                    SaleItem::create([
                        'sale_id'        => $sale->id,
                        'product_id'     => $prod->id,
                        'quantity'       => $itemData['quantity'],
                        'unit_price'     => $itemData['unit_price'],
                        'discount'       => $itemData['discount'],
                        'purchase_price' => $itemData['purchase_price'],
                        'subtotal'       => $itemData['subtotal'],
                    ]);
                    $itemsCreated++;

                    if ($deductStock) {
                        $this->stockService->decrease(
                            $prod->id,
                            $itemData['quantity'],
                            'OUT',
                            'Vente importée ' . $invoiceNumber,
                            'sale',
                            $sale->id,
                            $user->id
                        );
                    }
                }

                if ($amountPaid > 0) {
                    Payment::create([
                        'user_id'               => $user->id,
                        'payable_id'            => $sale->id,
                        'payable_type'          => Sale::class,
                        'method'                => $method === 'credit' ? 'cash' : $method,
                        'amount'                => $amountPaid,
                        'transaction_reference' => 'IMPORT-EXCEL',
                        'paid_at'               => $saleDate,
                    ]);
                }

                $salesCreated++;
            }
        });

        AuditService::log(
            'import.sales',
            "Import Excel ventes : {$salesCreated} ventes, {$itemsCreated} lignes, {$clientsCreated} clients créés",
            null,
            compact('salesCreated', 'itemsCreated', 'clientsCreated', 'skipped', 'deductStock'),
            $user->company_id,
            $user->id
        );

        return [
            'sales_created'   => $salesCreated,
            'items_created'   => $itemsCreated,
            'clients_created' => $clientsCreated,
            'skipped'         => $skipped,
            'errors'          => $errors,
        ];
    }

    /**
     * Lit la première feuille d'un classeur Excel/CSV et renvoie des lignes associatives normalisées.
     *
     * @return array<int, array<string, mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $spreadsheet = IOFactory::load($file->getRealPath());
        $sheet = $spreadsheet->getActiveSheet();
        $rawRows = $sheet->toArray(null, true, true, false);

        if (count($rawRows) < 2) {
            return [];
        }

        $rawHeaders = array_shift($rawRows);
        $headers = array_map(function ($header): string {
            $clean = trim((string) $header);
            if ($clean === '') {
                return '';
            }
            return Str::slug(Str::ascii(mb_strtolower($clean)), '_');
        }, $rawHeaders);

        $rows = [];
        foreach ($rawRows as $index => $values) {
            $rowNumber = $index + 2;
            $assoc = [];
            $hasValue = false;

            foreach ($headers as $colIndex => $key) {
                if ($key === '') {
                    continue;
                }
                $val = $values[$colIndex] ?? null;
                if ($val !== null && trim((string) $val) !== '') {
                    $hasValue = true;
                }
                $assoc[$key] = $val;
            }

            if ($hasValue) {
                $rows[$rowNumber] = $assoc;
            }
        }

        return $rows;
    }

    private function firstFilled(array $row, array $keys): string
    {
        foreach ($keys as $key) {
            if (array_key_exists($key, $row) && $row[$key] !== null) {
                $str = trim((string) $row[$key]);
                if ($str !== '') {
                    return $str;
                }
            }
        }

        return '';
    }

    private function parseInt(string $raw, int $default = 0): int
    {
        if ($raw === '') {
            return $default;
        }

        $clean = str_ireplace(['fcfa', 'xof', 'cfa', "\u{00A0}", ' '], '', trim($raw));
        if (preg_match('/^-?\d+(\.\d+)?$/', $clean)) {
            return (int) round((float) $clean);
        }

        $digits = preg_replace('/[^\d\-]/', '', $clean);
        return $digits !== '' && $digits !== '-' ? (int) $digits : $default;
    }

    private function parseDate(string $raw): ?Carbon
    {
        if ($raw === '') {
            return null;
        }

        if (is_numeric($raw) && (float) $raw > 20000) {
            try {
                return Carbon::instance(ExcelDate::excelToDateTimeObject((float) $raw));
            } catch (\Throwable) {
            }
        }

        foreach (['d/m/Y H:i', 'd/m/Y', 'd-m-Y', 'Y-m-d H:i:s', 'Y-m-d'] as $format) {
            try {
                return Carbon::createFromFormat($format, trim($raw));
            } catch (\Throwable) {
            }
        }

        try {
            return Carbon::parse($raw);
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @return array{0: Client, 1: bool}
     */
    private function resolveOrCreateClient(string $name, string $phone): array
    {
        if ($phone !== '') {
            $byPhone = Client::where('phone', $phone)->first();
            if ($byPhone) {
                return [$byPhone, false];
            }
        }

        $byName = Client::whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
        if ($byName) {
            return [$byName, false];
        }

        $created = Client::create([
            'name'  => $name,
            'phone' => $phone !== '' ? $phone : null,
        ]);

        return [$created, true];
    }

    private function findProduct(string $reference, string $designation): ?Product
    {
        if ($reference !== '') {
            $byRef = Product::whereRaw('LOWER(reference) = ?', [mb_strtolower($reference)])->first();
            if ($byRef) {
                return $byRef;
            }
        }

        if ($designation !== '') {
            return Product::whereRaw('LOWER(designation) = ?', [mb_strtolower($designation)])->first();
        }

        return null;
    }

    private function uniqueReference(string $seed): string
    {
        $base = strtoupper(Str::slug(Str::ascii($seed), '-') ?: 'IMP');
        $base = substr($base, 0, 20);
        $ref = $base;
        $i = 1;
        while (Product::withTrashed()->where('reference', $ref)->exists()) {
            $i++;
            $ref = substr($base, 0, 16) . '-' . $i;
        }

        return $ref;
    }

    private function generateInvoiceNumber(string $year): string
    {
        $last = Sale::where('invoice_number', 'like', "FAC-{$year}-%")
            ->lockForUpdate()
            ->orderBy('invoice_number', 'desc')
            ->value('invoice_number');
        $nextNumber = $last ? ((int) substr($last, -4)) + 1 : 1;

        do {
            $candidate = sprintf('FAC-%s-%04d', $year, $nextNumber);
            $nextNumber++;
        } while (Sale::where('invoice_number', $candidate)->exists());

        return $candidate;
    }

    /**
     * @return array<string, string>
     */
    private function buildPaymentMethodMap(): array
    {
        $map = [
            'especes'        => 'cash',
            'espece'         => 'cash',
            'cash'           => 'cash',
            'liquide'        => 'cash',
            'mobile_money'   => 'mobile_money',
            'mobile money'   => 'mobile_money',
            'momo'           => 'mobile_money',
            'mtn'            => 'mtn_momo',
            'mtn_momo'       => 'mtn_momo',
            'moov'           => 'moov_money',
            'moov_money'     => 'moov_money',
            'celtiis'        => 'celtiis',
            'virement'       => 'bank_transfer',
            'banque'         => 'bank_transfer',
            'bank_transfer'  => 'bank_transfer',
            'credit'         => 'credit',
            'a_credit'       => 'credit',
        ];

        foreach (PaymentMethod::all() as $pm) {
            $map[mb_strtolower($pm->code)] = $pm->code;
            $map[Str::slug(Str::ascii(mb_strtolower($pm->name)), '_')] = $pm->code;
            $map[mb_strtolower($pm->name)] = $pm->code;
        }

        return $map;
    }

    private function normalizeMethod(string $raw, array $methodMap): string
    {
        if ($raw === '') {
            return 'cash';
        }

        $lower = mb_strtolower(trim($raw));
        $slug = Str::slug(Str::ascii($lower), '_');

        return $methodMap[$lower] ?? $methodMap[$slug] ?? 'cash';
    }
}
