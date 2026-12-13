@php
    $fmt = fn ($n) => number_format((int) $n, 0, ',', ' ') . ' FCFA';
@endphp

<x-app-layout>
    <x-slot name="header">
        <div class="flex items-center justify-between flex-wrap gap-3">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">Inventaire {{ $inventorySession->reference }}</h2>
            <div class="flex items-center gap-3">
                <a href="{{ route('inventory.index') }}" class="text-sm text-gray-600 hover:underline">← Retour</a>
                <a href="{{ route('inventory.pdf', $inventorySession) }}" target="_blank"
                   class="px-4 py-2 bg-[#101d35] text-white text-xs font-bold uppercase rounded-md hover:bg-[#172b49]">
                    PV d'inventaire PDF
                </a>
            </div>
        </div>
    </x-slot>

    <div class="py-6" x-data="inventoryScanner()">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 space-y-5">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">{{ session('error') }}</div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-sm">
                <div class="p-4 bg-white rounded-lg shadow-sm border">
                    <div class="text-xs text-gray-500">Statut</div>
                    <div class="font-bold text-[#101d35]">{{ $inventorySession->status === 'completed' ? 'Validé et appliqué au stock' : 'Comptage en cours' }}</div>
                </div>
                <div class="p-4 bg-white rounded-lg shadow-sm border">
                    <div class="text-xs text-gray-500">Articles avec écart</div>
                    <div class="font-bold text-amber-700">{{ $discrepanciesCount }} / {{ $inventorySession->items->count() }}</div>
                </div>
                <div class="p-4 bg-white rounded-lg shadow-sm border">
                    <div class="text-xs text-gray-500">Valorisation nette de l'écart</div>
                    <div class="font-bold {{ $totalVarianceValue < 0 ? 'text-red-600' : 'text-emerald-700' }}">
                        {{ $totalVarianceValue > 0 ? '+' : '' }}{{ $fmt($totalVarianceValue) }}
                    </div>
                </div>
            </div>

            @if ($inventorySession->status === 'draft')
                <div class="bg-white rounded-lg shadow-sm p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="text-sm font-bold text-[#101d35]">Comptage rapide par scanner (chaque scan ajoute +1 au stock compté)</div>
                        <button type="button" @click="toggleCamera()"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold transition"
                                :class="cameraOpen ? 'bg-red-600 text-white' : 'bg-[#101d35] text-white'">
                            <span x-text="cameraOpen ? 'Arrêter la caméra' : 'Scanner avec la caméra'"></span>
                        </button>
                    </div>
                    <div x-show="scanMessage" x-cloak class="p-2 rounded bg-emerald-50 border border-emerald-200 text-emerald-900 text-xs" x-text="scanMessage"></div>
                    <div x-show="cameraOpen" x-cloak class="bg-[#101d35] text-white rounded-lg p-3 space-y-2">
                        <div x-show="cameraError" class="text-xs text-red-200" x-text="cameraError"></div>
                        <video x-ref="invVideoEl" class="w-full max-w-xs mx-auto rounded bg-black aspect-video object-cover" autoplay muted playsinline></video>
                    </div>
                </div>
            @endif

            <form method="POST" action="{{ route('inventory.counts', $inventorySession) }}" class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                @csrf
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">Code / Réf</th>
                            <th class="px-4 py-3 text-right">Stock théorique</th>
                            <th class="px-4 py-3 text-right">Stock compté</th>
                            <th class="px-4 py-3 text-right">Écart</th>
                            <th class="px-4 py-3 text-right">Valeur écart</th>
                            <th class="px-4 py-3">Motif / Note</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @foreach ($inventorySession->items as $item)
                            <tr class="hover:bg-gray-50">
                                <td class="px-4 py-2.5 font-medium text-[#101d35]">{{ $item->product->designation ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs text-gray-500">{{ $item->product->barcode ?: ($item->product->reference ?: '—') }}</td>
                                <td class="px-4 py-2.5 text-right">{{ $item->expected_quantity }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    @if ($inventorySession->status === 'draft')
                                        <input type="number" min="0"
                                               name="items[{{ $item->id }}][counted]"
                                               value="{{ $item->counted_quantity }}"
                                               data-barcode="{{ $item->product->barcode }}"
                                               data-reference="{{ $item->product->reference }}"
                                               class="w-24 text-right rounded-md border-gray-300 text-sm">
                                    @else
                                        {{ $item->counted_quantity }}
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-right font-semibold {{ $item->variance < 0 ? 'text-red-600' : ($item->variance > 0 ? 'text-emerald-700' : 'text-gray-400') }}">
                                    {{ $item->variance > 0 ? '+' : '' }}{{ $item->variance }}
                                </td>
                                <td class="px-4 py-2.5 text-right">{{ $fmt($item->variance_value) }}</td>
                                <td class="px-4 py-2.5">
                                    @if ($inventorySession->status === 'draft')
                                        <input type="text" name="items[{{ $item->id }}][reason]" value="{{ $item->reason }}"
                                               placeholder="Ex. : Casse, écart rayon..."
                                               class="w-full rounded-md border-gray-300 text-xs">
                                    @else
                                        {{ $item->reason ?: '—' }}
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>

                @if ($inventorySession->status === 'draft')
                    <div class="p-4 border-t bg-gray-50 flex flex-wrap items-center justify-end gap-3">
                        <button type="submit" class="px-4 py-2 bg-[#101d35] hover:bg-[#172b49] text-white text-xs font-bold uppercase rounded-md">
                            Enregistrer le comptage
                        </button>
                        <button type="submit" formaction="{{ route('inventory.finalize', $inventorySession) }}"
                                onclick="return confirm('Valider définitivement cet inventaire et appliquer tous les écarts au stock ?');"
                                class="px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] text-xs font-bold uppercase rounded-md">
                            Valider &amp; Mettre à jour le stock
                        </button>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <script>
        function inventoryScanner() {
            let webcam = null;
            return {
                cameraOpen: false,
                cameraError: '',
                scanMessage: '',

                init() {
                    if (window.StockProScanner) {
                        window.StockProScanner.attachHidScanner({
                            isEnabled: () => true,
                            onScan: (code) => this.incrementByCode(code),
                        });
                    }
                },

                incrementByCode(raw) {
                    const code = String(raw || '').trim().toLowerCase();
                    if (!code) return;
                    const inputs = Array.from(document.querySelectorAll('input[data-barcode], input[data-reference]'));
                    const match = inputs.find(el =>
                        (el.dataset.barcode || '').toLowerCase() === code ||
                        (el.dataset.reference || '').toLowerCase() === code
                    );
                    if (!match) {
                        this.scanMessage = `Code "${raw}" introuvable dans cette feuille d'inventaire.`;
                        return;
                    }
                    match.value = Number(match.value || 0) + 1;
                    match.focus();
                    this.scanMessage = `+1 compté pour le code ${raw} (nouvelle valeur : ${match.value}).`;
                    if (window.StockProScanner) window.StockProScanner.playScanBeep(true);
                },

                async toggleCamera() {
                    if (this.cameraOpen) {
                        if (webcam) webcam.stop();
                        this.cameraOpen = false;
                        return;
                    }
                    this.cameraOpen = true;
                    this.cameraError = '';
                    await this.$nextTick();
                    if (!window.StockProScanner) return;
                    webcam = webcam || window.StockProScanner.createWebcamScanner();
                    try {
                        await webcam.startSmart(this.$refs.invVideoEl, '', (code) => this.incrementByCode(code));
                    } catch (err) {
                        this.cameraError = webcam.friendlyError(err);
                    }
                },
            };
        }
    </script>
</x-app-layout>
