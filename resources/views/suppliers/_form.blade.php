<div>
    <x-input-label for="name" value="Nom du contact / fournisseur *" />
    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full"
                  :value="old('name', $supplier->name ?? '')" required autofocus />
    <x-input-error :messages="$errors->get('name')" class="mt-2" />
</div>

<div>
    <x-input-label for="company_name" value="Entreprise" />
    <x-text-input id="company_name" name="company_name" type="text" class="mt-1 block w-full"
                  :value="old('company_name', $supplier->company_name ?? '')" />
    <x-input-error :messages="$errors->get('company_name')" class="mt-2" />
</div>

<div>
    <x-input-label for="phone" value="Téléphone" />
    <x-text-input id="phone" name="phone" type="text" class="mt-1 block w-full"
                  :value="old('phone', $supplier->phone ?? '')" />
    <x-input-error :messages="$errors->get('phone')" class="mt-2" />
</div>

<div>
    <x-input-label for="email" value="Email" />
    <x-text-input id="email" name="email" type="email" class="mt-1 block w-full"
                  :value="old('email', $supplier->email ?? '')" />
    <x-input-error :messages="$errors->get('email')" class="mt-2" />
</div>

<div>
    <x-input-label for="address" value="Adresse" />
    <x-text-input id="address" name="address" type="text" class="mt-1 block w-full"
                  :value="old('address', $supplier->address ?? '')" />
    <x-input-error :messages="$errors->get('address')" class="mt-2" />
</div>
