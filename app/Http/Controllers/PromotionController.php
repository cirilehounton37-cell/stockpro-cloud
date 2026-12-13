<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\Promotion;
use App\Services\AuditService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PromotionController extends Controller
{
    public function index(): View
    {
        $promotions = Promotion::with(['product:id,designation', 'category:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('ends_at')
            ->paginate(15);

        $products = Product::orderBy('designation')->get(['id', 'designation']);
        $categories = Category::orderBy('name')->get(['id', 'name']);

        return view('promotions.index', compact('promotions', 'products', 'categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $companyId = TenantContext::id();
        $data = $request->validate([
            'name'           => ['required', 'string', 'max:120'],
            'product_id'     => ['nullable', Rule::exists('products', 'id')->where('company_id', $companyId)],
            'category_id'    => ['nullable', Rule::exists('categories', 'id')->where('company_id', $companyId)],
            'discount_type'  => ['required', Rule::in(['percent', 'fixed'])],
            'discount_value' => ['required', 'integer', 'min:1'],
            'min_quantity'   => ['required', 'integer', 'min:1'],
            'starts_at'      => ['required', 'date'],
            'ends_at'        => ['required', 'date', 'after_or_equal:starts_at'],
        ]);

        if ($data['discount_type'] === 'percent' && $data['discount_value'] > 95) {
            return back()->withInput()->with('error', 'Une remise en pourcentage ne peut pas dépasser 95 %.');
        }

        $promo = Promotion::create($data + ['is_active' => true]);
        AuditService::log('promotion.created', "Création promotion {$promo->name}", $promo);

        return redirect()->route('promotions.index')->with('success', "Promotion « {$promo->name} » créée.");
    }

    public function toggle(Promotion $promotion): RedirectResponse
    {
        $promotion->update(['is_active' => ! $promotion->is_active]);

        return back()->with('success', 'Statut de la promotion mis à jour.');
    }
}
