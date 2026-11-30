@props(['value'])
@php
    $v = $value instanceof \BackedEnum ? $value->value : (string) $value;
    $label = method_exists($value, 'label') ? $value->label() : str($v)->replace('_', ' ')->title();
    $color = match ($v) {
        'paid', 'succeeded', 'transferred', 'fulfilled' => 'bg-emerald-100 text-emerald-800',
        'pending', 'awaiting_payment', 'processing' => 'bg-amber-100 text-amber-800',
        'partially_refunded', 'partially_reversed', 'after_transfer' => 'bg-orange-100 text-orange-800',
        'refunded', 'reversed', 'canceled', 'before_transfer' => 'bg-sky-100 text-sky-800',
        'failed', 'payment_failed' => 'bg-rose-100 text-rose-800',
        default => 'bg-slate-100 text-slate-700',
    };
@endphp
<span {{ $attributes->merge(['class' => "badge $color"]) }}>{{ $label }}</span>
