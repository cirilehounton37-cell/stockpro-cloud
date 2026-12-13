<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Nouvel achat (réception de marchandise)" subtitle="Approvisionnement, remise et règlement fournisseur" icon="truck" color="#F97316">
            <a href="{{ route('purchases.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Historique</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-6">
        <div class="max-w-5xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('purchases.store') }}"
                  x-data="purchaseForm()"
                  @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                  class="space-y-4">
                @csrf

                @include('purchases._form-fields', ['inDrawer' => false])

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('purchases.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" :disabled="rows.length === 0 || !supplierId || submitting"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#10B981] hover:bg-[#059669] rounded-xl font-bold text-xs text-white uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed">
                        <x-icon name="save" class="w-4 h-4" />
                        <span x-text="submitting ? 'Enregistrement...' : 'Enregistrer l\'achat'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
