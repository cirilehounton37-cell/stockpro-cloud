<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Nouvelle vente (Caisse / POS)" subtitle="Scanner caméra, lecteur USB/Bluetooth et encaissement rapide" icon="shopping-cart" color="#EC4899">
            <a href="{{ route('sales.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Historique</span>
            </a>
        </x-module-header>
    </x-slot>

    <style>[x-cloak] { display: none !important; }</style>

    <div class="py-6">
        <div class="max-w-6xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('sales.store') }}"
                  x-data="saleForm({ inDrawer: false })"
                  x-init="init()"
                  @submit="if (submitting) { $event.preventDefault(); return; } submitting = true;"
                  class="space-y-4">
                @csrf
                <input type="hidden" name="idempotency_key" value="{{ $idempotencyKey }}">

                @include('sales._form-fields', ['inDrawer' => false])

                <div class="flex items-center justify-end gap-4">
                    <a href="{{ route('sales.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" :disabled="rows.length === 0 || submitting"
                            class="inline-flex items-center gap-2 px-5 py-2.5 bg-[#10B981] hover:bg-[#059669] text-white rounded-xl font-bold text-xs uppercase tracking-widest disabled:opacity-50 disabled:cursor-not-allowed">
                        <x-icon name="save" class="w-4 h-4" />
                        <span>Valider et enregistrer la vente</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
