<?php

namespace App\Http\Controllers;

use App\Models\Client;
use App\Models\CustomerDebt;
use App\Models\Product;
use App\Models\ProductBatch;
use App\Models\ProductSerial;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;

class NotificationAndSearchController extends Controller
{
    public function search(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $results = [];

        foreach (Product::where('designation', 'like', "%{$q}%")
            ->orWhere('reference', 'like', "%{$q}%")
            ->orWhere('barcode', 'like', "%{$q}%")
            ->limit(5)->get(['id', 'designation', 'reference', 'sale_price', 'stock_quantity']) as $p) {
            $results[] = [
                'group' => 'Produit',
                'title' => $p->designation,
                'meta'  => ($p->reference ?: '—') . ' · Stock : ' . $p->stock_quantity . ' · ' . number_format((int) $p->sale_price, 0, ',', ' ') . ' F',
                'url'   => route('products.show', $p),
            ];
        }

        foreach (Sale::where('invoice_number', 'like', "%{$q}%")
            ->limit(5)->get(['id', 'invoice_number', 'total_amount', 'created_at']) as $s) {
            $results[] = [
                'group' => 'Facture',
                'title' => $s->invoice_number,
                'meta'  => $s->created_at?->format('d/m/Y') . ' · ' . number_format((int) $s->total_amount, 0, ',', ' ') . ' F',
                'url'   => route('sales.show', $s),
            ];
        }

        foreach (Client::where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")
            ->limit(5)->get(['id', 'name', 'phone']) as $c) {
            $results[] = [
                'group' => 'Client',
                'title' => $c->name,
                'meta'  => $c->phone ?: 'Sans téléphone',
                'url'   => route('clients.show', $c),
            ];
        }

        foreach (Supplier::where('name', 'like', "%{$q}%")->orWhere('company_name', 'like', "%{$q}%")
            ->limit(4)->get(['id', 'name', 'company_name']) as $sup) {
            $results[] = [
                'group' => 'Fournisseur',
                'title' => $sup->name,
                'meta'  => $sup->company_name ?: 'Fournisseur',
                'url'   => route('suppliers.show', $sup),
            ];
        }

        foreach (ProductSerial::with('product:id,designation')
            ->where('serial_number', 'like', "%{$q}%")
            ->orWhere('imei', 'like', "%{$q}%")
            ->limit(4)->get() as $sn) {
            $results[] = [
                'group' => 'IMEI / Série',
                'title' => $sn->serial_number . ($sn->imei ? " ({$sn->imei})" : ''),
                'meta'  => ($sn->product->designation ?? 'Produit') . ' · ' . $sn->status,
                'url'   => route('tracking.serials', ['search' => $sn->serial_number]),
            ];
        }

        return response()->json(['results' => $results]);
    }

    public function notifications(): JsonResponse
    {
        $user = Auth::user();
        $isManager = $user?->can('dashboard.full') ?? false;
        $today = Carbon::today();
        $in3Days = $today->copy()->addDays(3);
        $in30Days = $today->copy()->addDays(30);

        $alerts = [];

        $outCount = Product::where('stock_quantity', '<=', 0)->count();
        if ($outCount > 0) {
            $alerts[] = [
                'level' => 'danger',
                'title' => "{$outCount} produit(s) en rupture de stock",
                'url'   => route('products.index', ['stock' => 'out']),
            ];
        }

        $lowCount = Product::where('stock_quantity', '>', 0)->whereColumn('stock_quantity', '<=', 'stock_alert')->count();
        if ($lowCount > 0) {
            $alerts[] = [
                'level' => 'warning',
                'title' => "{$lowCount} produit(s) sous le seuil d'alerte",
                'url'   => route('products.index', ['stock' => 'low']),
            ];
        }

        $expiringCount = ProductBatch::whereDate('expiry_date', '<=', $in30Days)->count()
            + Product::whereNotNull('expiry_date')->whereDate('expiry_date', '<=', $in30Days)->count();
        if ($expiringCount > 0) {
            $alerts[] = [
                'level' => 'warning',
                'title' => "{$expiringCount} lot(s)/produit(s) périmé(s) ou expirant sous 30 j",
                'url'   => route('tracking.batches'),
            ];
        }

        if ($isManager) {
            $clientDueSoon = Sale::where('status', 'completed')->where('balance_due', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<=', $in3Days)->count()
                + CustomerDebt::whereIn('status', ['unpaid', 'partial'])->whereNotNull('due_date')->whereDate('due_date', '<=', $in3Days)->count();

            if ($clientDueSoon > 0) {
                $alerts[] = [
                    'level' => 'danger',
                    'title' => "{$clientDueSoon} créance(s) client échue(s) ou à échéance ≤ 3 j",
                    'url'   => route('debts.index'),
                ];
            }

            $supplierDueSoon = Purchase::where('status', 'received')->where('balance_due', '>', 0)->whereNotNull('due_date')->whereDate('due_date', '<=', $in3Days)->count();
            if ($supplierDueSoon > 0) {
                $alerts[] = [
                    'level' => 'warning',
                    'title' => "{$supplierDueSoon} dette(s) fournisseur à régler sous 3 j",
                    'url'   => route('purchases.index'),
                ];
            }
        }

        return response()->json([
            'count'  => count($alerts),
            'alerts' => $alerts,
        ]);
    }
}
