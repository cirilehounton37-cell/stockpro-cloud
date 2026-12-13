<?php

namespace App\Http\Controllers;

use App\Models\Payment;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\AuditService;
use App\Services\DocumentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SupplierController extends Controller
{
    public function index(Request $request): View
    {
        $query = Supplier::withCount(['purchases as purchases_count' => fn ($q) => $q->where('status', 'received')])
            ->withSum(['purchases as total_purchases' => fn ($q) => $q->where('status', 'received')], 'total_amount')
            ->withSum(['purchases as debt' => fn ($q) => $q->where('status', 'received')], 'balance_due');

        if ($request->filled('q')) {
            $term = '%' . $request->input('q') . '%';
            $query->where(fn ($q) => $q->where('name', 'like', $term)
                ->orWhere('company_name', 'like', $term)
                ->orWhere('phone', 'like', $term)
                ->orWhere('email', 'like', $term));
        }

        if ($request->boolean('debt')) {
            $query->whereHas('purchases', fn ($q) => $q->where('status', 'received')->where('balance_due', '>', 0));
        }

        $suppliers = $query->orderBy('name')->paginate(15)->appends($request->except('page'));

        return view('suppliers.index', compact('suppliers'));
    }

    public function create(): View
    {
        return view('suppliers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'email'        => ['nullable', 'email', 'max:255'],
            'address'      => ['nullable', 'string', 'max:255'],
            'city'         => ['nullable', 'string', 'max:100'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier = Supplier::create($data);

        AuditService::log('supplier.created', "Création du fournisseur {$supplier->name}", $supplier);

        if ($request->input('_drawer') === 'supplier_create') {
            return redirect()->route('suppliers.index')->with('success', "Fournisseur {$supplier->name} créé avec succès.");
        }

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Fournisseur créé avec succès');
    }

    /**
     * Fiche détaillée d'un fournisseur : coordonnées, historique d'achats et dettes.
     */
    public function show(Supplier $supplier): View
    {
        $purchases = $supplier->purchases()
            ->with('buyer:id,name')
            ->orderByDesc('created_at')
            ->paginate(15);

        $received = $supplier->purchases()->where('status', 'received');
        $totalPurchases = (int) (clone $received)->sum('total_amount');
        $totalPaid = (int) (clone $received)->sum('amount_paid');
        $balanceDue = (int) (clone $received)->sum('balance_due');

        $payments = Payment::where('payable_type', Purchase::class)
            ->whereIn('payable_id', $supplier->purchases()->pluck('id'))
            ->orderByDesc('paid_at')
            ->limit(15)
            ->get();

        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('suppliers.show', compact(
            'supplier',
            'purchases',
            'totalPurchases',
            'totalPaid',
            'balanceDue',
            'payments',
            'methodLabels'
        ));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.edit', compact('supplier'));
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'name'         => ['required', 'string', 'max:255'],
            'company_name' => ['nullable', 'string', 'max:255'],
            'phone'        => ['nullable', 'string', 'max:30'],
            'email'        => ['nullable', 'email', 'max:255'],
            'address'      => ['nullable', 'string', 'max:255'],
            'city'         => ['nullable', 'string', 'max:100'],
            'notes'        => ['nullable', 'string', 'max:1000'],
        ]);

        $supplier->update($data);

        AuditService::log('supplier.updated', "Modification du fournisseur {$supplier->name}", $supplier);

        return redirect()->route('suppliers.show', $supplier)->with('success', 'Fournisseur mis à jour');
    }

    public function destroy(Supplier $supplier): RedirectResponse
    {
        if ($supplier->purchases()->exists() || Product::withTrashed()->where('supplier_id', $supplier->id)->exists()) {
            return back()->with('error', 'Ce fournisseur possède un historique d\'achats ou de produits : il ne peut pas être supprimé.');
        }

        $name = $supplier->name;
        $supplier->delete();

        AuditService::log('supplier.deleted', "Suppression du fournisseur {$name}");

        return redirect()->route('suppliers.index')->with('success', 'Fournisseur supprimé');
    }

    public function statement(Supplier $supplier, DocumentService $docs)
    {
        $purchases = $supplier->purchases()->where('status', 'received')->orderByDesc('created_at')->get();
        $totalPurchases = (int) $purchases->sum('total_amount');
        $totalPaid = (int) $purchases->sum('amount_paid');
        $balanceDue = (int) $purchases->sum('balance_due');
        $company = $docs->companyHeader();

        return Pdf::loadView('documents.supplier-statement', compact(
            'supplier',
            'purchases',
            'totalPurchases',
            'totalPaid',
            'balanceDue',
            'company'
        ))->setPaper('a4')->stream('releve-fournisseur-' . $supplier->id . '.pdf');
    }
}
