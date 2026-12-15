@props(['title', 'subtitle' => null, 'icon', 'color' => '#2563EB'])

<div class="flex items-center justify-between flex-wrap gap-3 min-w-0 max-w-full">
    <div class="flex items-center gap-3 min-w-0">
        <span class="w-10 h-10 rounded-xl flex items-center justify-center shrink-0 border"
              style="background-color: {{ $color }}15; color: {{ $color }}; border-color: {{ $color }}33;">
            <x-icon :name="$icon" class="w-5 h-5" />
        </span>
        <div class="min-w-0">
            <h2 class="font-bold text-lg sm:text-xl text-[#14213D] leading-tight break-words">{{ $title }}</h2>
            @if ($subtitle)
                <p class="text-xs text-slate-500 break-words">{{ $subtitle }}</p>
            @endif
        </div>
    </div>
    @if (trim((string) $slot) !== '')
        <div class="flex items-center gap-2 flex-wrap max-w-full">
            {{ $slot }}
        </div>
    @endif
</div>
