<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Modifier le produit</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('products.update', $product) }}" enctype="multipart/form-data"
                  x-data="{ purchase: {{ (int) old('purchase_price', $product->purchase_price) }}, sale: {{ (int) old('sale_price', $product->sale_price) }} }"
                  class="bg-white shadow-sm rounded-lg p-6 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <x-input-label for="designation" value="Désignation *" />
                        <x-text-input id="designation" name="designation" type="text" class="mt-1 block w-full" :value="old('designation', $product->designation)" required />
                        <x-input-error :messages="$errors->get('designation')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="brand" value="Marque" />
                        <x-text-input id="brand" name="brand" type="text" class="mt-1 block w-full" :value="old('brand', $product->brand)" placeholder="Ex: HP, Samsung, Nestlé..." />
                        <x-input-error :messages="$errors->get('brand')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="reference" value="Référence" />
                        <x-text-input id="reference" name="reference" type="text" class="mt-1 block w-full" :value="old('reference', $product->reference)" />
                        <x-input-error :messages="$errors->get('reference')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="barcode" value="Code-barres" />
                        <x-text-input id="barcode" name="barcode" type="text" class="mt-1 block w-full" :value="old('barcode', $product->barcode)" />
                        <x-input-error :messages="$errors->get('barcode')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="category_id" value="Catégorie *" />
                        <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm" required>
                            <option value="">-- Sélectionner --</option>
                            @foreach ($categories as $cat)
                                <option value="{{ $cat->id }}" @selected(old('category_id', $product->category_id) == $cat->id)>{{ $cat->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('category_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="supplier_id" value="Fournisseur principal" />
                        <select id="supplier_id" name="supplier_id" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
                            <option value="">-- Aucun --</option>
                            @foreach ($suppliers as $sup)
                                <option value="{{ $sup->id }}" @selected(old('supplier_id', $product->supplier_id) == $sup->id)>{{ $sup->name }}</option>
                            @endforeach
                        </select>
                        <x-input-error :messages="$errors->get('supplier_id')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="purchase_price" value="Prix d'achat (FCFA) *" />
                        <x-text-input id="purchase_price" name="purchase_price" type="number" min="0" x-model.number="purchase" class="mt-1 block w-full" :value="old('purchase_price', $product->purchase_price)" required />
                        <x-input-error :messages="$errors->get('purchase_price')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="sale_price" value="Prix de vente (FCFA) *" />
                        <x-text-input id="sale_price" name="sale_price" type="number" min="0" x-model.number="sale" class="mt-1 block w-full" :value="old('sale_price', $product->sale_price)" required />
                        <x-input-error :messages="$errors->get('sale_price')" class="mt-2" />
                        <p class="mt-1 text-xs font-semibold" :class="(sale - purchase) >= 0 ? 'text-emerald-700' : 'text-red-600'">
                            Marge unitaire : <span x-text="(Number(sale || 0) - Number(purchase || 0)).toLocaleString('fr-FR')"></span> FCFA
                        </p>
                    </div>

                    <div>
                        <x-input-label for="stock_quantity" value="Quantité disponible *" />
                        <x-text-input id="stock_quantity" name="stock_quantity" type="number" min="0" class="mt-1 block w-full" :value="old('stock_quantity', $product->stock_quantity)" required />
                        <x-input-error :messages="$errors->get('stock_quantity')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="stock_alert" value="Quantité minimale (seuil d'alerte) *" />
                        <x-text-input id="stock_alert" name="stock_alert" type="number" min="0" class="mt-1 block w-full" :value="old('stock_alert', $product->stock_alert)" required />
                        <x-input-error :messages="$errors->get('stock_alert')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="unit" value="Unité *" />
                        <x-text-input id="unit" name="unit" type="text" class="mt-1 block w-full" :value="old('unit', $product->unit)" required />
                        <x-input-error :messages="$errors->get('unit')" class="mt-2" />
                    </div>

                    <div>
                        <x-input-label for="photo" value="Photo (jpeg/png/webp, max 2 Mo)" />
                        @if ($product->photo_path)
                            <div class="my-2">
                                <img src="{{ Storage::url($product->photo_path) }}" alt="{{ $product->designation }}" class="h-20 w-20 rounded object-cover" />
                            </div>
                        @endif
                        <input id="photo" name="photo" type="file" class="mt-1 block w-full text-sm" accept="image/jpeg,image/png,image/webp" />
                        <x-input-error :messages="$errors->get('photo')" class="mt-2" />
                    </div>

                    <div class="md:col-span-2">
                        <x-input-label for="description" value="Description" />
                        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('description', $product->description) }}</textarea>
                        <x-input-error :messages="$errors->get('description')" class="mt-2" />
                    </div>
                </div>

                <div class="flex justify-end items-center gap-4 pt-2">
                    <a href="{{ route('products.show', $product) }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" class="inline-flex items-center px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                        Mettre à jour
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
