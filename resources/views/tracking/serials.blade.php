<x-app-layout>
    <x-slot name="header">
        <x-module-header title="Numéros de série, IMEI & Garanties" subtitle="Traçabilité par appareil et validité des garanties clients" icon="smartphone" color="#8B5CF6">
            <a href="{{ route('products.index') }}" class="sp-btn-secondary">
                <x-icon name="arrow-left" class="w-4 h-4" />
                <span>Produits</span>
            </a>
        </x-module-header>
    </x-slot>

    <div class="py-4 sm:py-6">
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 space-y-6">
            @if (session('success'))
                <div class="p-3 bg-green-100 text-green-800 rounded text-sm">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="p-3 bg-red-100 text-red-800 rounded text-sm">
                    <ul class="list-disc ms-5">
                        @foreach ($errors->all() as $error) <li>{{ $error }}</li> @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('tracking.serials.store') }}" class="bg-white shadow-sm sm:rounded-lg p-6 space-y-4">
                @csrf
                <h3 class="text-sm font-bold text-[#101d35]">Enregistrer un numéro de série / IMEI</h3>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-sm">
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Produit *</label>
                        <select name="product_id" required class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">Choisir...</option>
                            @foreach ($products as $p)
                                <option value="{{ $p->id }}">{{ $p->designation }} {{ $p->warranty_months > 0 ? "({$p->warranty_months} mois gar.)" : '' }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Numéro de série (S/N) *</label>
                        <input type="text" name="serial_number" required placeholder="Scannez ou saisissez le S/N" class="mt-1 block w-full rounded-md border-gray-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">IMEI (téléphones)</label>
                        <input type="text" name="imei" placeholder="15 chiffres IMEI" class="mt-1 block w-full rounded-md border-gray-300 text-sm font-mono">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Statut</label>
                        <select name="status" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="in_stock">En stock</option>
                            <option value="sold">Vendu (active la garantie)</option>
                            <option value="defective">Défectueux / SAV</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-gray-700">Client (si vendu)</label>
                        <select name="client_id" class="mt-1 block w-full rounded-md border-gray-300 text-sm">
                            <option value="">—</option>
                            @foreach ($clients as $c)
                                <option value="{{ $c->id }}">{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <button type="submit" class="w-full px-4 py-2 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase">
                            Enregistrer N° Série
                        </button>
                    </div>
                </div>
            </form>

            <form method="GET" class="bg-white shadow-sm sm:rounded-lg p-4 flex flex-wrap gap-3 items-center">
                <input type="text" name="search" value="{{ $search }}" placeholder="Rechercher S/N, IMEI ou produit..." class="flex-1 min-w-[200px] rounded-md border-gray-300 text-sm">
                <select name="status" class="rounded-md border-gray-300 text-sm">
                    <option value="">Tous statuts</option>
                    <option value="in_stock" @selected($status === 'in_stock')>En stock</option>
                    <option value="sold" @selected($status === 'sold')>Vendu</option>
                    <option value="defective" @selected($status === 'defective')>Défectueux / SAV</option>
                    <option value="returned" @selected($status === 'returned')>Retourné</option>
                </select>
                <button type="submit" class="px-4 py-2 bg-[#101d35] text-white rounded-md text-xs font-bold uppercase">Rechercher</button>
            </form>

            <div class="bg-white shadow-sm sm:rounded-lg overflow-x-auto">
                <table class="min-w-full text-sm">
                    <thead class="bg-gray-50 text-left text-gray-600">
                        <tr>
                            <th class="px-4 py-3">Produit</th>
                            <th class="px-4 py-3">N° Série / IMEI</th>
                            <th class="px-4 py-3">Client</th>
                            <th class="px-4 py-3">Fin de garantie</th>
                            <th class="px-4 py-3">Statut</th>
                            <th class="px-4 py-3 text-right">Mettre à jour</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse ($serials as $s)
                            <tr>
                                <td class="px-4 py-2.5 font-medium">{{ $s->product->designation ?? '—' }}</td>
                                <td class="px-4 py-2.5 font-mono text-xs">
                                    <div>S/N: {{ $s->serial_number }}</div>
                                    @if ($s->imei) <div class="text-gray-500">IMEI: {{ $s->imei }}</div> @endif
                                </td>
                                <td class="px-4 py-2.5">{{ $s->client->name ?? '—' }}</td>
                                <td class="px-4 py-2.5 text-xs">
                                    @if ($s->warranty_expires_at)
                                        <span class="{{ $s->warranty_expires_at->isPast() ? 'text-red-600 font-semibold' : 'text-emerald-700 font-semibold' }}">
                                            {{ $s->warranty_expires_at->format('d/m/Y') }}
                                            ({{ $s->warranty_expires_at->isPast() ? 'Expirée' : 'Sous garantie' }})
                                        </span>
                                    @else
                                        —
                                    @endif
                                </td>
                                <td class="px-4 py-2.5 text-xs font-semibold">{{ $s->status }}</td>
                                <td class="px-4 py-2.5 text-right">
                                    <form method="POST" action="{{ route('tracking.serials.status', $s) }}" class="inline-flex items-center gap-1">
                                        @csrf
                                        <select name="status" class="rounded border-gray-300 text-xs py-1">
                                            <option value="in_stock" @selected($s->status === 'in_stock')>En stock</option>
                                            <option value="sold" @selected($s->status === 'sold')>Vendu</option>
                                            <option value="defective" @selected($s->status === 'defective')>Défectueux</option>
                                            <option value="returned" @selected($s->status === 'returned')>Retourné</option>
                                        </select>
                                        <button type="submit" class="px-2 py-1 bg-[#101d35] text-white rounded text-xs">OK</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">Aucun numéro de série / IMEI enregistré.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div>{{ $serials->links() }}</div>
        </div>
    </div>
</x-app-layout>
