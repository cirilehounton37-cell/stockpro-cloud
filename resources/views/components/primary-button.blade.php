<button {{ $attributes->merge(['type' => 'submit', 'class' => 'inline-flex items-center justify-center gap-2 px-4 py-2 bg-[#10B981] border border-transparent rounded-lg font-bold text-xs text-white uppercase tracking-wider hover:bg-[#059669] focus:bg-[#059669] active:bg-[#047857] focus:outline-none focus:ring-2 focus:ring-[#10B981] focus:ring-offset-2 shadow-sm transition ease-in-out duration-150']) }}>
    {{ $slot }}
</button>
