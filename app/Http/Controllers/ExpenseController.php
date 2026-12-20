<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\PaymentMethod;
use App\Services\AuditService;
use App\Services\TenantStorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExpenseController extends Controller
{
    public const DEFAULT_CATEGORIES = [
        'Transport',
        'Électricité',
        'Internet',
        'Loyer',
        'Entretien',
        'Salaires',
        'Autres dépenses',
    ];

    public function index(Request $request): View
    {
        $query = Expense::with('user:id,name');

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->input('date_to'));
        }
        if ($request->filled('category')) {
            $query->where('category', $request->input('category'));
        }
        if ($request->filled('payment_method')) {
            $query->where('payment_method', $request->input('payment_method'));
        }

        $totalFiltered = (int) (clone $query)->sum('amount');
        $expenses = $query->orderByDesc('expense_date')->orderByDesc('id')->paginate(20)->appends($request->except('page'));

        $categories = Expense::select('category')->distinct()->orderBy('category')->pluck('category')
            ->merge(self::DEFAULT_CATEGORIES)->unique()->values();
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();
        $methodLabels = PaymentMethod::pluck('name', 'code')->all();

        return view('expenses.index', compact(
            'expenses',
            'totalFiltered',
            'categories',
            'paymentMethods',
            'methodLabels'
        ));
    }

    public function create(): View
    {
        $categories = self::DEFAULT_CATEGORIES;
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();

        return view('expenses.create', compact('categories', 'paymentMethods'));
    }

    public function store(Request $request, TenantStorageService $tenantStorage): RedirectResponse
    {
        $allowedMethods = array_values(array_unique(array_merge(
            ['cash', 'mobile_money', 'mtn_momo', 'moov_money', 'celtiis', 'bank_transfer'],
            PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->pluck('code')->all()
        )));

        $data = $request->validate([
            'category'       => ['required', 'string', 'max:100'],
            'amount'         => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', Rule::in($allowedMethods)],
            'expense_date'   => ['required', 'date'],
            'reference'      => ['nullable', 'string', 'max:100'],
            'attachment'     => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'description'    => ['nullable', 'string', 'max:1000'],
        ]);

        if ($request->hasFile('attachment')) {
            $data['attachment_path'] = $tenantStorage->storeUploadedFile($request->file('attachment'), 'expenses');
        }

        $data['user_id'] = Auth::id();
        $expense = Expense::create($data);

        AuditService::log(
            'expense.created',
            "Dépense enregistrée : {$expense->category} ({$expense->amount} FCFA)",
            $expense
        );

        return redirect()->route('expenses.index')->with('success', 'Dépense enregistrée avec succès.');
    }

    public function edit(Expense $expense): View
    {
        $categories = self::DEFAULT_CATEGORIES;
        $paymentMethods = PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->orderBy('sort_order')->get();

        return view('expenses.edit', compact('expense', 'categories', 'paymentMethods'));
    }

    public function update(Request $request, Expense $expense, TenantStorageService $tenantStorage): RedirectResponse
    {
        $allowedMethods = array_values(array_unique(array_merge(
            ['cash', 'mobile_money', 'mtn_momo', 'moov_money', 'celtiis', 'bank_transfer'],
            PaymentMethod::where('is_active', true)->where('code', '!=', 'credit')->pluck('code')->all()
        )));

        $data = $request->validate([
            'category'          => ['required', 'string', 'max:100'],
            'amount'            => ['required', 'integer', 'min:1'],
            'payment_method'    => ['required', Rule::in($allowedMethods)],
            'expense_date'      => ['required', 'date'],
            'reference'         => ['nullable', 'string', 'max:100'],
            'attachment'        => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:4096'],
            'remove_attachment' => ['nullable', 'boolean'],
            'description'       => ['nullable', 'string', 'max:1000'],
        ]);

        unset($data['attachment'], $data['remove_attachment']);

        if ($request->boolean('remove_attachment') && $expense->attachment_path) {
            $tenantStorage->deleteMedia($expense->attachment_path);
            $data['attachment_path'] = null;
        }

        if ($request->hasFile('attachment')) {
            $tenantStorage->deleteMedia($expense->attachment_path);
            $data['attachment_path'] = $tenantStorage->storeUploadedFile($request->file('attachment'), 'expenses');
        }

        $expense->update($data);

        AuditService::log(
            'expense.updated',
            "Modification dépense : {$expense->category} ({$expense->amount} FCFA)",
            $expense
        );

        return redirect()->route('expenses.index')->with('success', 'Dépense mise à jour.');
    }

    public function destroy(Expense $expense, TenantStorageService $tenantStorage): RedirectResponse
    {
        $desc = "{$expense->category} ({$expense->amount} FCFA)";
        $tenantStorage->deleteMedia($expense->attachment_path);
        $expense->delete();

        AuditService::log('expense.deleted', "Suppression dépense : {$desc}");

        return redirect()->route('expenses.index')->with('success', 'Dépense supprimée.');
    }
}
