@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'border-slate-300 focus:border-[#2563EB] focus:ring-[#2563EB]/25 rounded-lg shadow-sm text-sm']) }}>
