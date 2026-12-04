<?php

namespace App\Http\Controllers;

use App\Http\Requests\CategoryRequest;
use App\Models\Category;
use App\Services\AuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class CategoryController extends Controller
{
    /**
     * Liste des catégories avec recherche et compteur de produits.
     */
    public function index(Request $request): View
    {
        $query = Category::withCount('products');

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('slug', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
            });
        }

        $categories = $query->orderBy('name')->paginate(15)->appends($request->except('page'));

        return view('categories.index', compact('categories'));
    }

    public function create(): View
    {
        return view('categories.create');
    }

    public function store(CategoryRequest $request): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category = Category::create($data);

        AuditService::log('category.created', "Création de la catégorie {$category->name}", $category);

        return redirect()->route('categories.index')->with('success', 'Catégorie créée avec succès');
    }

    /**
     * Affiche les détails d'une catégorie et ses produits.
     */
    public function show(Category $category): View
    {
        $products = $category->products()
            ->with('supplier:id,name')
            ->orderBy('designation')
            ->paginate(20);

        return view('categories.show', compact('category', 'products'));
    }

    public function edit(Category $category): View
    {
        return view('categories.edit', compact('category'));
    }

    public function update(CategoryRequest $request, Category $category): RedirectResponse
    {
        $data = $request->validated();
        if (empty($data['slug'])) {
            $data['slug'] = Str::slug($data['name']);
        }

        $category->update($data);

        AuditService::log('category.updated', "Modification de la catégorie {$category->name}", $category);

        return redirect()->route('categories.index')->with('success', 'Catégorie mise à jour');
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->withTrashed()->exists()) {
            return back()->with('error', 'Impossible de supprimer cette catégorie : des produits y sont rattachés.');
        }

        $name = $category->name;
        $category->delete();

        AuditService::log('category.deleted', "Suppression de la catégorie {$name}");

        return back()->with('success', 'Catégorie supprimée');
    }
}
