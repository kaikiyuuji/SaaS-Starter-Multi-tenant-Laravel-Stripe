@props(['tone' => 'default'])

@php
    $classes = [
        'default' => 'border-zinc-200 bg-zinc-100 text-zinc-700',
        'success' => 'border-emerald-200 bg-emerald-50 text-emerald-700',
        'muted' => 'border-zinc-200 bg-white text-zinc-500',
    ][$tone] ?? '';
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center rounded-md border px-2 py-0.5 text-xs font-medium {$classes}"]) }}>
    {{ $slot }}
</span>
