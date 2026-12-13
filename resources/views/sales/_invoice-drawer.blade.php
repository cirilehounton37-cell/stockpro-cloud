<x-side-drawer
    name="sale-invoice"
    title="Aperçu de la facture"
    subtitle="Détail de facturation, articles et impression PDF"
    icon="receipt"
    iconColor="#6366F1"
    maxWidth="w-full md:w-[74vw] lg:w-[46vw] lg:min-w-[560px]"
>
    <div
        x-data="{
            sale: null,
            loadInvoice(data) { this.sale = data; },
            fmt(v) { return new Intl.NumberFormat('fr-FR').format(Number(v || 0)); }
        }"
        x-on:open-sale-invoice.window="loadInvoice($event.detail); $dispatch('open-drawer', 'sale-invoice')"
        class="flex-1 flex flex-col min-h-0"
    >
        <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4 space-y-4 bg-white" x-show="sale">
            {{-- En-tête Facture (Indigo) --}}
            <section class="rounded-xl border border-[#C7D2FE] bg-[#EEF2FF]/60 p-4 flex flex-wrap items-start justify-between gap-3">
                <div>
                    <div class="text-xs font-semibold text-slate-500">N° Facture</div>
                    <div class="text-lg font-extrabold text-[#14213D]" x-text="sale?.invoice_number"></div>
                    <div class="text-xs text-slate-600 mt-1">
                        Date : <span class="font-semibold" x-text="sale?.date"></span> ·
                        Vendeur : <span class="font-semibold" x-text="sale?.seller"></span>
                    </div>
                </div>
                <div class="text-right space-y-1">
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold"
                          :class="sale?.status === 'completed' ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800'"
                          x-text="sale?.status === 'completed' ? 'Complétée' : 'Annulée'"></span>
                    <div class="text-xs text-slate-600">
                        Client : <strong class="text-slate-900" x-text="sale?.client_name"></strong>
                    </div>
                    <div class="text-xs text-slate-600">
                        Paiement : <span class="font-semibold" x-text="sale?.payment_method"></span>
                    </div>
                </div>
            </section>

            {{-- Articles facturés --}}
            <section class="rounded-xl border border-slate-200 bg-white overflow-hidden shadow-sm">
                <div class="px-4 py-2.5 bg-slate-50 border-b border-slate-200 text-xs font-bold text-slate-700">
                    Lignes de facture
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full text-xs">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="px-3 py-2">Produit</th>
                                <th class="px-2 py-2 text-center">Qté</th>
                                <th class="px-2 py-2 text-right">PU (FCFA)</th>
                                <th class="px-2 py-2 text-right">Remise</th>
                                <th class="px-3 py-2 text-right">Sous-total</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            <template x-for="(item, idx) in (sale?.items || [])" :key="idx">
                                <tr>
                                    <td class="px-3 py-2 font-semibold text-slate-800" x-text="item.name"></td>
                                    <td class="px-2 py-2 text-center" x-text="item.qty"></td>
                                    <td class="px-2 py-2 text-right" x-text="fmt(item.unit_price)"></td>
                                    <td class="px-2 py-2 text-right" x-text="fmt(item.discount)"></td>
                                    <td class="px-3 py-2 text-right font-bold" x-text="fmt(item.subtotal)"></td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </section>

            {{-- Totaux de facture (Vert) --}}
            <section class="rounded-xl border border-[#D1FAE5] bg-[#ECFDF5]/60 p-4 space-y-1.5 text-xs">
                <div class="flex justify-between text-slate-600" x-show="Number(sale?.global_discount || 0) > 0">
                    <span>Remise commerciale globale</span>
                    <span>- <span x-text="fmt(sale?.global_discount)"></span> FCFA</span>
                </div>
                <div class="flex justify-between text-base font-extrabold text-[#14213D]">
                    <span>Total facture</span>
                    <span><span x-text="fmt(sale?.total_amount)"></span> FCFA</span>
                </div>
                <div class="flex justify-between text-slate-700">
                    <span>Montant payé</span>
                    <span class="font-bold text-emerald-700"><span x-text="fmt(sale?.amount_paid)"></span> FCFA</span>
                </div>
                <div class="flex justify-between font-bold"
                     :class="Number(sale?.balance_due || 0) > 0 ? 'text-[#EF4444]' : 'text-[#10B981]'">
                    <span>Reste à payer</span>
                    <span><span x-text="fmt(sale?.balance_due)"></span> FCFA</span>
                </div>
            </section>
        </div>

        <div class="shrink-0 px-5 sm:px-6 py-3.5 border-t border-slate-200 bg-white flex flex-wrap items-center justify-between gap-2">
            <button type="button" @click="$dispatch('close-drawer', 'sale-invoice')"
                    class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl border border-slate-200 bg-slate-100 hover:bg-slate-200 text-slate-800 text-xs font-bold transition">
                <x-icon name="x" class="w-4 h-4" />
                <span>Fermer</span>
            </button>

            <div class="flex flex-wrap items-center gap-2" x-show="sale">
                <a :href="sale?.receipt_url" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#14213D] hover:bg-[#1E293B] text-white text-xs font-bold transition">
                    <x-icon name="printer" class="w-3.5 h-3.5" />
                    <span>Reçu A5</span>
                </a>
                <a :href="sale?.invoice_url" target="_blank"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#6366F1] hover:bg-[#4F46E5] text-white text-xs font-bold transition">
                    <x-icon name="download" class="w-3.5 h-3.5" />
                    <span>Facture PDF</span>
                </a>
                <a :href="sale?.show_url"
                   class="inline-flex items-center gap-1.5 px-3 py-2 rounded-xl bg-[#2563EB] hover:bg-[#1D4ED8] text-white text-xs font-bold transition">
                    <x-icon name="eye" class="w-3.5 h-3.5" />
                    <span>Détails</span>
                </a>
            </div>
        </div>
    </div>
</x-side-drawer>
