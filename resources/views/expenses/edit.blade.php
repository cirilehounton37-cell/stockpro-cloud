<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Modifier la dépense</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('expenses.update', $expense) }}" enctype="multipart/form-data" class="bg-white shadow-sm rounded-lg p-6 space-y-5">
                @csrf
                @method('PUT')
                @include('expenses._form')
                <div class="flex justify-end items-center gap-4 pt-2">
                    <a href="{{ route('expenses.index') }}" class="text-sm text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" class="px-5 py-2.5 bg-[#18bd8b] hover:bg-[#42dfad] text-[#101d35] rounded-md font-bold text-xs uppercase tracking-widest">
                        Enregistrer
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
