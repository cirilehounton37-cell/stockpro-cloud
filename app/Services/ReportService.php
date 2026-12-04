<?php

namespace App\Services;

use App\Models\CustomerDebt;
use App\Models\Expense;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Support\TenantContext;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Génère les 8 rapports métier sur une période réelle (aucune donnée fictive).
 */
class ReportService
{
    public const TYPES = [
        'sales'        => 'Rapport des ventes',
        'purchases'    => 'Rapport des achats',
        'profits'      => 'Rapport des bénéfices',
        'expenses'     => 'Rapport des dépenses',
        'debts'        => 'Rapport des dettes et crédits',
        'stock'        => 'Rapport des stocks',
        'top_products' => 'Produits les plus vendus',
        'movements'    => 'Mouvements de stock',
    ];

    public const PERIODS = [
        'today'     => "Aujourd'hui",
        'yesterday' => 'Hier',
        'week'      => 'Cette semaine',
        'month'     => 'Ce mois',
        'year'      => 'Cette année',
        'custom'    => 'Période personnalisée',
    ];

    public function resolvePeriod(string $period, ?string $dateFrom = null, ?string $dateTo = null): array
    {
        $now = Carbon::now();

        return match ($period) {
            'today'     => [$now->copy()->startOfDay(), $now->copy()->endOfDay()],
            'yesterday' => [$now->copy()->subDay()->startOfDay(), $now->copy()->subDay()->endOfDay()],
            'week'      => [$now->copy()->startOfWeek(), $now->copy()->endOfDay()],
            'year'      => [$now->copy()->startOfYear(), $now->copy()->endOfDay()],
            'custom'    => [
                $dateFrom ? Carbon::parse($dateFrom)->startOfDay() : $now->copy()->startOfMonth(),
                $dateTo ? Carbon::parse($dateTo)->endOfDay() : $now->copy()->endOfDay(),
            ],
            default     => [$now->copy()->startOfMonth(), $now->copy()->endOfDay()],
        };
    }

    public function build(string $type, Carbon $from, Carbon $to): array
    {
        $type = array_key_exists($type, self::TYPES) ? $type : 'sales';
        $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';

        return match ($type) {
            'sales'        => $this->salesReport($from, $to, $fmt),
            'purchases'    => $this->purchasesReport($from, $to, $fmt),
            'profits'      => $this->profitsReport($from, $to, $fmt),
            'expenses'     => $this->expensesReport($from, $to, $fmt),
            'debts'        => $this->debtsReport($fmt),
            'stock'        => $this->stockReport($fmt),
            'top_products' => $this->topProductsReport($from, $to, $fmt),
            'movements'    => $this->movementsReport($from, $to),
        };
    }

    private function salesReport(Carbon $from, Carbon $to, callable $fmt): array
    {
        $sales = Sale::with(['client:id,name', 'seller:id,name'])
            ->where('status', 'completed')
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->get();

        $total = (int) $sales->sum('total_amount');
        $paid = (int) $sales->sum('amount_paid');
        $due = (int) $sales->sum('balance_due');

        return [
            'title'    => self::TYPES['sales'],
            'headings' => ['N° Facture', 'Date', 'Client', 'Vendeur', 'Total (FCFA)', 'Payé (FCFA)', 'Reste dû (FCFA)'],
            'rows'     => $sales->map(fn ($s) => [
                $s->invoice_number,
                $s->created_at->format('d/m/Y H:i'),
                $s->client->name ?? 'Client comptant',
                $s->seller->name ?? '—',
                (int) $s->total_amount,
                (int) $s->amount_paid,
                (int) $s->balance_due,
            ])->all(),
            'summary'  => [
                'Nombre de ventes' => (string) $sales->count(),
                'Chiffre d\'affaires' => $fmt($total),
                'Montant encaissé' => $fmt($paid),
                'Reste à recouvrer' => $fmt($due),
            ],
        ];
    }

    private function purchasesReport(Carbon $from, Carbon $to, callable $fmt): array
    {
        $purchases = Purchase::with(['supplier:id,name', 'buyer:id,name'])
            ->where('status', 'received')
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->get();

        return [
            'title'    => self::TYPES['purchases'],
            'headings' => ['Référence', 'Date', 'Fournisseur', 'Acheteur', 'Total (FCFA)', 'Payé (FCFA)', 'Reste dû (FCFA)'],
            'rows'     => $purchases->map(fn ($p) => [
                $p->reference,
                $p->created_at->format('d/m/Y H:i'),
                $p->supplier->name ?? '—',
                $p->buyer->name ?? '—',
                (int) $p->total_amount,
                (int) $p->amount_paid,
                (int) $p->balance_due,
            ])->all(),
            'summary'  => [
                'Nombre d\'achats' => (string) $purchases->count(),
                'Total des achats' => $fmt($purchases->sum('total_amount')),
                'Montant payé'     => $fmt($purchases->sum('amount_paid')),
                'Dettes restantes' => $fmt($purchases->sum('balance_due')),
            ],
        ];
    }

    private function profitsReport(Carbon $from, Carbon $to, callable $fmt): array
    {
        $fin = app(FinanceService::class)->summary($from, $to);

        return [
            'title'    => self::TYPES['profits'],
            'headings' => ['Indicateur financier', 'Montant (FCFA)'],
            'rows'     => [
                ['Chiffre d\'affaires (ventes validées)', $fin['revenue']],
                ['Coût d\'achat des marchandises vendues', $fin['cogs']],
                ['Bénéfice brut', $fin['gross_profit']],
                ['Total des dépenses de fonctionnement', $fin['expenses_total']],
                ['Bénéfice net estimé', $fin['net_profit']],
                ['Total des approvisionnements (achats)', $fin['purchases_total']],
            ],
            'summary'  => [
                'Chiffre d\'affaires'  => $fmt($fin['revenue']),
                'Bénéfice brut'        => $fmt($fin['gross_profit']),
                'Dépenses'             => $fmt($fin['expenses_total']),
                'Bénéfice net estimé'  => $fmt($fin['net_profit']),
            ],
        ];
    }

    private function expensesReport(Carbon $from, Carbon $to, callable $fmt): array
    {
        $expenses = Expense::with('user:id,name')
            ->whereDate('expense_date', '>=', $from->toDateString())
            ->whereDate('expense_date', '<=', $to->toDateString())
            ->orderByDesc('expense_date')
            ->get();

        return [
            'title'    => self::TYPES['expenses'],
            'headings' => ['Date', 'Catégorie', 'Description', 'Mode paiement', 'Utilisateur', 'Montant (FCFA)'],
            'rows'     => $expenses->map(fn ($e) => [
                $e->expense_date->format('d/m/Y'),
                $e->category,
                $e->description ?: '—',
                $e->payment_method,
                $e->user->name ?? '—',
                (int) $e->amount,
            ])->all(),
            'summary'  => [
                'Nombre d\'écritures' => (string) $expenses->count(),
                'Total des dépenses'  => $fmt($expenses->sum('amount')),
            ],
        ];
    }

    private function debtsReport(callable $fmt): array
    {
        $rows = [];

        $sales = Sale::with('client:id,name')
            ->where('status', 'completed')
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->get();
        foreach ($sales as $s) {
            $rows[] = [
                'Créance client (Vente)',
                $s->invoice_number,
                $s->client->name ?? '—',
                $s->due_date ? $s->due_date->format('d/m/Y') : '—',
                (int) $s->total_amount,
                (int) $s->amount_paid,
                (int) $s->balance_due,
            ];
        }

        $manualDebts = CustomerDebt::with('client:id,name')
            ->whereIn('status', ['unpaid', 'partial'])
            ->orderBy('due_date')
            ->get();
        foreach ($manualDebts as $d) {
            $rows[] = [
                'Créance client (Dette)',
                $d->reference,
                $d->client->name ?? '—',
                $d->due_date ? $d->due_date->format('d/m/Y') : '—',
                (int) $d->amount,
                (int) $d->amount_paid,
                (int) $d->balance_due,
            ];
        }

        $purchases = Purchase::with('supplier:id,name')
            ->where('status', 'received')
            ->where('balance_due', '>', 0)
            ->orderBy('due_date')
            ->get();
        foreach ($purchases as $p) {
            $rows[] = [
                'Dette fournisseur',
                $p->reference,
                $p->supplier->name ?? '—',
                $p->due_date ? $p->due_date->format('d/m/Y') : '—',
                (int) $p->total_amount,
                (int) $p->amount_paid,
                (int) $p->balance_due,
            ];
        }

        $fin = app(FinanceService::class);

        return [
            'title'    => self::TYPES['debts'],
            'headings' => ['Type', 'Référence', 'Tiers', 'Échéance', 'Total (FCFA)', 'Payé (FCFA)', 'Reste dû (FCFA)'],
            'rows'     => $rows,
            'summary'  => [
                'Total créances clients'   => $fmt($fin->totalClientReceivables()),
                'Total dettes fournisseurs' => $fmt($fin->totalSupplierPayables()),
            ],
        ];
    }

    private function stockReport(callable $fmt): array
    {
        $products = Product::with('category:id,name')
            ->orderBy('designation')
            ->get();

        $costVal = 0;
        $saleVal = 0;
        $rows = [];
        foreach ($products as $p) {
            $c = (int) $p->stock_quantity * (int) $p->purchase_price;
            $s = (int) $p->stock_quantity * (int) $p->sale_price;
            $costVal += $c;
            $saleVal += $s;
            $rows[] = [
                $p->designation,
                $p->reference ?: '—',
                $p->category->name ?? '—',
                (int) $p->stock_quantity,
                (int) $p->stock_alert,
                (int) $p->purchase_price,
                (int) $p->sale_price,
                $c,
            ];
        }

        return [
            'title'    => self::TYPES['stock'],
            'headings' => ['Produit', 'Référence', 'Catégorie', 'Stock', 'Seuil alerte', 'Prix achat', 'Prix vente', 'Valeur achat (FCFA)'],
            'rows'     => $rows,
            'summary'  => [
                'Produits actifs'      => (string) $products->count(),
                'Valeur stock (achat)' => $fmt($costVal),
                'Valeur stock (vente)' => $fmt($saleVal),
            ],
        ];
    }

    private function topProductsReport(Carbon $from, Carbon $to, callable $fmt): array
    {
        $companyId = TenantContext::id();

        $items = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.company_id', $companyId)
            ->where('sales.status', 'completed')
            ->whereBetween('sales.created_at', [$from, $to])
            ->groupBy('products.id', 'products.designation', 'products.reference')
            ->selectRaw('products.designation, products.reference, SUM(sale_items.quantity) as qty, SUM(sale_items.subtotal) as revenue, SUM(sale_items.subtotal - (sale_items.purchase_price * sale_items.quantity)) as profit')
            ->orderByDesc('qty')
            ->limit(50)
            ->get();

        return [
            'title'    => self::TYPES['top_products'],
            'headings' => ['Produit', 'Référence', 'Quantité vendue', 'Chiffre d\'affaires (FCFA)', 'Marge brute (FCFA)'],
            'rows'     => $items->map(fn ($i) => [
                $i->designation,
                $i->reference ?: '—',
                (int) $i->qty,
                (int) $i->revenue,
                (int) $i->profit,
            ])->all(),
            'summary'  => [
                'Articles classés' => (string) $items->count(),
                'Total CA'         => $fmt($items->sum('revenue')),
                'Marge brute'      => $fmt($items->sum('profit')),
            ],
        ];
    }

    private function movementsReport(Carbon $from, Carbon $to): array
    {
        $movements = StockMovement::with(['product:id,designation', 'user:id,name'])
            ->whereBetween('created_at', [$from, $to])
            ->orderByDesc('created_at')
            ->limit(300)
            ->get();

        return [
            'title'    => self::TYPES['movements'],
            'headings' => ['Date', 'Produit', 'Type', 'Quantité', 'Avant', 'Après', 'Motif', 'Utilisateur'],
            'rows'     => $movements->map(fn ($m) => [
                $m->created_at?->format('d/m/Y H:i'),
                $m->product->designation ?? '—',
                $m->type,
                (int) $m->quantity,
                (int) $m->quantity_before,
                (int) $m->quantity_after,
                $m->reason ?: '—',
                $m->user->name ?? '—',
            ])->all(),
            'summary'  => [
                'Mouvements affichés' => (string) $movements->count(),
            ],
        ];
    }
}
