@props(['label', 'value', 'icon' => null, 'hint' => null, 'tone' => 'default'])
@php
    $iconTone = match ($tone) {
        'brand' => 'bg-brand-50 text-brand-700',
        'good' => 'bg-emerald-50 text-emerald-700',
        'warn' => 'bg-amber-50 text-amber-700',
        'bad' => 'bg-rose-50 text-rose-700',
        default => 'bg-stone-100 text-stone-700',
    };
@endphp
<div {{ $attributes->merge(['class' => 'card p-5']) }}>
    <div class="flex items-start justify-between gap-3">
        <p class="text-sm font-medium text-stone-500">{{ $label }}</p>
        @if ($icon)
            <span class="grid size-9 place-items-center rounded-xl {{ $iconTone }}"><x-icon :name="$icon" class="size-5" /></span>
        @endif
    </div>
    <p class="mt-2 font-display text-3xl font-semibold tracking-tight">{{ $value }}</p>
    @if ($hint)
        <p class="mt-1 text-xs text-stone-500">{{ $hint }}</p>
    @endif
</div>
