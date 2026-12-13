<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#EF4444] border border-transparent rounded-lg font-bold text-xs text-white uppercase tracking-wider hover:bg-[#DC2626] active:bg-[#B91C1C] focus:outline-none focus:ring-2 focus:ring-[#EF4444] focus:ring-offset-2 shadow-sm transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
