<div class="grid grid-cols-1 md:grid-cols-2 gap-4">
    <div>
        <x-input-label for="category" value="Catégorie *" />
        <input id="category" name="category" list="expense-categories" type="text"
               value="{{ old('category', $expense->category ?? '') }}" required
               placeholder="Ex: Transport, Électricité, Loyer..."
               class="mt-1 block w-full border-gray-300 rounded-md shadow-sm text-sm">
        <datalist id="expense-categories">
            @foreach ($categories as $cat)
                <option value="{{ $cat }}">
            @endforeach
        </datalist>
        <x-input-error :messages="$errors->get('category')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="amount" value="Montant (FCFA) *" />
        <x-text-input id="amount" name="amount" type="number" min="1" class="mt-1 block w-full"
                      :value="old('amount', $expense->amount ?? '')" required />
        <x-input-error :messages="$errors->get('amount')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="expense_date" value="Date de la dépense *" />
        <x-text-input id="expense_date" name="expense_date" type="date" class="mt-1 block w-full"
                      :value="old('expense_date', isset($expense) ? $expense->expense_date->format('Y-m-d') : now()->toDateString())" required />
        <x-input-error :messages="$errors->get('expense_date')" class="mt-2" />
    </div>

    <div>
        <x-input-label for="payment_method" value="Mode de paiement *" />
        <select id="payment_method" name="payment_method" required class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">
            @forelse ($paymentMethods as $pm)
                <option value="{{ $pm->code }}" @selected(old('payment_method', $expense->payment_method ?? 'cash') === $pm->code)>{{ $pm->name }}</option>
            @empty
                <option value="cash">Espèces</option>
                <option value="mtn_momo">MTN Mobile Money</option>
                <option value="moov_money">Moov Money</option>
                <option value="celtiis">Celtiis</option>
                <option value="bank_transfer">Virement bancaire</option>
            @endforelse
        </select>
        <x-input-error :messages="$errors->get('payment_method')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="reference" value="Référence / Pièce justificative (facultatif)" />
        <x-text-input id="reference" name="reference" type="text" class="mt-1 block w-full"
                      :value="old('reference', $expense->reference ?? '')" />
        <x-input-error :messages="$errors->get('reference')" class="mt-2" />
    </div>

    <div class="md:col-span-2">
        <x-input-label for="description" value="Description" />
        <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm text-sm">{{ old('description', $expense->description ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-2" />
    </div>
</div>
