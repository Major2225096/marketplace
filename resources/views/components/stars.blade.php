@props(['rating' => 0, 'count' => null, 'size' => 'size-4'])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-1']) }} title="{{ number_format($rating, 1) }} out of 5">
    <span class="flex">
        @for ($i = 1; $i <= 5; $i++)
            <svg class="{{ $size }} {{ $rating >= $i - 0.25 ? 'text-amber-500' : ($rating >= $i - 0.75 ? 'text-amber-300' : 'text-stone-300') }}" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M10.868 2.884c-.321-.772-1.415-.772-1.736 0l-1.83 4.401-4.753.381c-.833.067-1.171 1.107-.536 1.651l3.62 3.102-1.106 4.637c-.194.813.691 1.456 1.405 1.02L10 15.591l4.069 2.485c.713.436 1.598-.207 1.404-1.02l-1.106-4.637 3.62-3.102c.635-.544.297-1.584-.536-1.65l-4.752-.382-1.831-4.401Z" clip-rule="evenodd" />
            </svg>
        @endfor
    </span>
    @if ($count !== null)
        <span class="text-xs text-stone-500">{{ number_format($rating, 1) }} ({{ $count }})</span>
    @endif
</span>
