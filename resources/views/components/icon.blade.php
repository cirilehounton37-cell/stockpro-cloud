@props(['name', 'class' => 'w-4 h-4 shrink-0'])

@php
    static $svgCache = [];
    $safeName = preg_replace('/[^a-z0-9\-]/i', '', (string) $name);
    if (! isset($svgCache[$safeName])) {
        $path = resource_path('icons/lucide/' . $safeName . '.svg');
        $raw = is_file($path) ? (string) file_get_contents($path) : '';
        $raw = preg_replace('/<!--.*?-->/s', '', $raw);
        $raw = preg_replace('/\s+class="[^"]*"/', '', $raw, 1);
        $raw = preg_replace('/\s+(width|height)="\d+"/', '', $raw);
        $svgCache[$safeName] = trim($raw);
    }
    $mergedClass = trim('inline-block shrink-0 ' . $class);
    $svg = $svgCache[$safeName]
        ? preg_replace('/<svg\b/', '<svg aria-hidden="true" class="' . e($mergedClass) . '"', $svgCache[$safeName], 1)
        : '';
@endphp

{!! $svg !!}
