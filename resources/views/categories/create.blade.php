<?php

/**
 * resources/views/categories/create.blade.php
 */
?>
<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">Créer une catégorie</h2>
    </x-slot>

    <div class="py-6">
        <div class="max-w-3xl mx-auto sm:px-6 lg:px-8">
            @if (session('error'))
                <div class="mb-4 p-3 bg-red-100 text-red-800 rounded">{{ session('error') }}</div>
            @endif

            <form method="POST" action="{{ route('categories.store') }}" class="bg-white shadow-sm rounded p-6">
                @csrf
                <div class="mb-4">
                    <x-input-label for="name" :value="'Nom'" />
                    <x-text-input id="name" name="name" type="text" class="mt-1 block w-full" :value="old('name')" required autofocus />
                    <x-input-error :messages="$errors->get('name')" class="mt-2" />
                </div>
                <div class="mb-4">
                    <x-input-label for="slug" :value="'Slug (généré automatiquement si vide)'" />
                    <x-text-input id="slug" name="slug" type="text" class="mt-1 block w-full" :value="old('slug')" />
                    <x-input-error :messages="$errors->get('slug')" class="mt-2" />
                </div>
                <div class="mb-4">
                    <x-input-label for="description" :value="'Description'" />
                    <textarea id="description" name="description" rows="3" class="mt-1 block w-full rounded-md border-gray-300 shadow-sm">{{ old('description') }}</textarea>
                    <x-input-error :messages="$errors->get('description')" class="mt-2" />
                </div>
                <div class="flex justify-end">
                    <a href="{{ route('categories.index') }}" class="mr-4 text-gray-600 hover:underline">Annuler</a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-gray-800 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-gray-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-gray-500">
                        Créer
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
