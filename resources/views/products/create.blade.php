<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Nouveau produit" subtitle="Enregistrement article, code-barres, unités et prix FCFA" icon="package" color="#8B5CF6">
            <a href="{{ route('products.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Retour</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form
                method="POST"
                action="{{ route('products.store') }}"
                enctype="multipart/form-data"
                x-data="productCreateFormState({
                    inDrawer: false,
                    brands: @js(($brands ?? collect())->values()->all()),
                    subcategoriesByCategory: @js($subcategoriesByCategory ?? []),
                    initialCategoryId: @js((string) old('category_id', '')),
                    initialSubcategory: @js((string) old('subcategory', '')),
                    initialBrand: @js((string) old('brand', '')),
                    initialPurchasePrice: @js((int) old('purchase_price', 0)),
                    initialSalePrice: @js((int) old('sale_price', 0)),
                    initialPromoPrice: @js(old('promo_price', '')),
                    initialStockQuantity: @js((int) old('stock_quantity', 0)),
                    initialStockAlert: @js((int) old('stock_alert', $defaultAlert ?? 5)),
                    initialUnit: @js((string) old('unit', $units[0] ?? 'pièce')),
                    initialBarcode: @js((string) old('barcode', request('barcode', ''))),
                    initialType: @js((string) old('barcode_type', 'AUTO')),
                    initiallyAdvancedOpen: @js($errors->any()),
                    lookupUrl: @js(route('api.products.by-barcode')),
                    generateUrl: @js(route('api.products.generate-barcode')),
                    csrfToken: @js(csrf_token()),
                })"
                x-init="init()"
                @submit="handleSubmit($event)"
                class="bg-white shadow-sm rounded-2xl border border-slate-200 p-6 space-y-5"
            >
                @csrf

                @include('products._create-form-fields', ['inDrawer' => false])

                <div class="flex justify-end items-center gap-3 pt-4 border-t border-slate-200">
                    <a href="{{ route('products.index') }}" class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold transition">
                        <x-icon name="x" class="w-4 h-4" />
                        <span>Annuler</span>
                    </a>
                    <button
                        type="submit"
                        :disabled="submitting"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-[#10B981] hover:bg-[#059669] text-white text-xs font-extrabold shadow-sm transition disabled:opacity-60 disabled:cursor-not-allowed"
                    >
                        <svg x-show="submitting" x-cloak class="w-4 h-4 animate-spin" viewBox="0 0 24 24" fill="none">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                        </svg>
                        <span x-show="!submitting" class="inline-flex">
                            <x-icon name="check-circle-2" class="w-4 h-4" />
                        </span>
                        <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer le produit'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
