@props(['product'])
<div class="group relative flex flex-col">
    <a href="{{ route('shop.show', $product) }}" class="relative block aspect-square overflow-hidden rounded-2xl bg-stone-100">
        <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy"
             class="size-full object-cover transition duration-500 group-hover:scale-105">
        @if ($product->is_featured)
            <span class="badge absolute top-3 left-3 bg-white/90 text-stone-800 shadow-sm backdrop-blur">Bestseller</span>
        @endif
        @if ($product->stock > 0 && $product->stock <= 10)
            <span class="badge absolute top-3 right-3 bg-brand-600 text-white">Only {{ $product->stock }} left</span>
        @endif
    </a>
    <div class="mt-3 flex flex-1 flex-col">
        <a href="{{ route('makers.show', $product->seller) }}" class="text-xs font-medium tracking-wide text-stone-500 uppercase hover:text-brand-700">{{ $product->seller->store_name }}</a>
        <a href="{{ route('shop.show', $product) }}" class="mt-0.5 font-medium text-stone-900 hover:text-brand-700">{{ $product->name }}</a>
        @if ($product->reviews_count)
            <x-stars :rating="$product->rating" :count="$product->reviews_count" size="size-3.5" class="mt-1" />
        @endif
        <div class="mt-auto flex items-center justify-between pt-2">
            <span class="font-semibold">@money($product->price)</span>
            <form method="POST" action="{{ route('cart.store', $product) }}">
                @csrf
                <button class="btn-secondary btn-sm" aria-label="Add {{ $product->name }} to basket">
                    <x-icon name="plus" class="size-3.5" /> Add
                </button>
            </form>
        </div>
    </div>
</div>
