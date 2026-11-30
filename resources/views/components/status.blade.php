@props(['value'])
@php
    $v = $value instanceof \BackedEnum ? $value->value : (string) $value;
    $label = $value instanceof \BackedEnum && method_exists($value, 'label') ? $value->label() : str($v)->replace('_', ' ')->title();
    [$color, $dot] = match ($v) {
        'paid', 'succeeded', 'transferred', 'fulfilled' => ['bg-emerald-50 text-emerald-700 ring-emerald-600/20', 'bg-emerald-500'],
        'pending', 'awaiting_payment', 'processing' => ['bg-amber-50 text-amber-800 ring-amber-600/20', 'bg-amber-500'],
        'partially_refunded', 'partially_reversed', 'after_transfer' => ['bg-orange-50 text-orange-800 ring-orange-600/20', 'bg-orange-500'],
        'refunded', 'reversed', 'canceled', 'before_transfer' => ['bg-sky-50 text-sky-800 ring-sky-600/20', 'bg-sky-500'],
        'failed', 'payment_failed' => ['bg-rose-50 text-rose-700 ring-rose-600/20', 'bg-rose-500'],
        default => ['bg-stone-100 text-stone-700 ring-stone-500/20', 'bg-stone-400'],
    };
@endphp
<span {{ $attributes->merge(['class' => "badge ring-1 ring-inset $color"]) }}><span class="size-1.5 rounded-full {{ $dot }}"></span>{{ $label }}</span>
