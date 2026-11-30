<x-layouts.store :title="$product->name" :description="str($product->description)->limit(150)">
    <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6">
        <nav class="flex items-center gap-1 text-xs text-stone-500">
            <a href="{{ route('home') }}" class="hover:text-ink">Home</a><x-icon name="chevron-right" class="size-3" />
            <a href="{{ route('shop.index', ['category' => $product->category?->slug]) }}" class="hover:text-ink">{{ $product->category?->name ?? 'Shop' }}</a><x-icon name="chevron-right" class="size-3" />
            <span class="text-ink">{{ $product->name }}</span>
        </nav>

        <div class="mt-6 grid gap-10 lg:grid-cols-2 lg:gap-16">
            <div class="overflow-hidden rounded-3xl bg-stone-100">
                <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" class="aspect-square size-full object-cover">
            </div>

            <div class="lg:py-4">
                <a href="{{ route('makers.show', $product->seller) }}" class="eyebrow hover:text-brand-800">{{ $product->seller->store_name }}</a>
                <h1 class="mt-2 font-display text-4xl font-semibold">{{ $product->name }}</h1>
                @if ($product->reviews_count)
                    <a href="#reviews" class="mt-3 inline-block"><x-stars :rating="$product->rating" :count="$product->reviews_count" /></a>
                @endif
                <p class="mt-6 font-display text-3xl font-semibold">@money($product->price)</p>
                <p class="mt-6 leading-relaxed text-stone-600">{{ $product->description }}</p>

                <form method="POST" action="{{ route('cart.store', $product) }}" class="mt-8 flex items-end gap-3">
                    @csrf
                    <div>
                        <label class="label" for="quantity">Quantity</label>
                        <input class="input w-24" id="quantity" type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}">
                    </div>
                    <button class="btn-brand flex-1 py-3 text-base sm:flex-none sm:px-10" @disabled($product->stock < 1)><x-icon name="shopping-bag" /> Add to basket</button>
                </form>
                <p class="mt-3 text-sm {{ $product->stock <= 10 ? 'text-brand-700' : 'text-emerald-700' }}">
                    {{ $product->stock <= 10 ? 'Only '.$product->stock.' left in stock' : 'In stock, dispatched within 3 working days' }}
                </p>

                <ul class="mt-8 space-y-3 border-t border-stone-200 pt-6 text-sm text-stone-600">
                    <li class="flex gap-3"><x-icon name="truck" class="text-stone-400" /> Tracked UK delivery, free on orders over £50</li>
                    <li class="flex gap-3"><x-icon name="refund" class="text-stone-400" /> 30-day returns, refunded to your original payment method</li>
                    <li class="flex gap-3"><x-icon name="banknotes" class="text-stone-400" /> {{ 100 - $product->seller->commission_bps / 100 }}% of the price goes straight to {{ $product->seller->store_name }}</li>
                </ul>

                <a href="{{ route('makers.show', $product->seller) }}" class="mt-8 flex items-center gap-4 rounded-2xl border border-stone-200 bg-white p-4 transition hover:border-stone-300 hover:shadow-sm">
                    <img src="{{ $product->seller->bannerUrl() }}" alt="" class="size-16 rounded-xl object-cover">
                    <div class="min-w-0">
                        <p class="font-semibold">{{ $product->seller->store_name }}</p>
                        <p class="flex items-center gap-1 text-xs text-stone-500"><x-icon name="map-pin" class="size-3.5" /> {{ $product->seller->location }}</p>
                        <p class="mt-1 truncate text-sm text-stone-600">{{ $product->seller->tagline }}</p>
                    </div>
                    <x-icon name="chevron-right" class="ml-auto text-stone-400" />
                </a>
            </div>
        </div>

        {{-- Reviews --}}
        <section id="reviews" class="mt-20 grid gap-10 lg:grid-cols-[280px_1fr]">
            <div>
                <h2 class="font-display text-2xl font-semibold">Customer reviews</h2>
                @if ($product->reviews_count)
                    <div class="mt-4 flex items-center gap-3">
                        <span class="font-display text-5xl font-semibold">{{ number_format($product->rating, 1) }}</span>
                        <div><x-stars :rating="$product->rating" /><p class="text-sm text-stone-500">{{ $product->reviews_count }} reviews</p></div>
                    </div>
                    <div class="mt-6 space-y-2">
                        @foreach ($distribution as $stars => $count)
                            <div class="flex items-center gap-3 text-sm">
                                <span class="w-3 text-stone-500">{{ $stars }}</span>
                                <div class="h-2 flex-1 overflow-hidden rounded-full bg-stone-200"><div class="h-full rounded-full bg-amber-500" style="width: {{ $product->reviews_count ? $count / $product->reviews_count * 100 : 0 }}%"></div></div>
                                <span class="w-6 text-right text-stone-500">{{ $count }}</span>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="divide-y divide-stone-200">
                @forelse ($product->reviews as $review)
                    <article class="py-6 first:pt-0">
                        <div class="flex items-center justify-between gap-4">
                            <x-stars :rating="$review->rating" />
                            <time class="text-xs text-stone-500">{{ $review->created_at->format('j M Y') }}</time>
                        </div>
                        <h3 class="mt-2 font-semibold">{{ $review->title }}</h3>
                        <p class="mt-1 text-stone-600">{{ $review->body }}</p>
                        <p class="mt-2 text-xs text-stone-500">{{ $review->author_name }} · <span class="text-emerald-700">Verified buyer</span></p>
                    </article>
                @empty
                    <p class="text-stone-500">No reviews yet.</p>
                @endforelse
            </div>
        </section>

        @if ($related->isNotEmpty())
            <section class="mt-20">
                <h2 class="font-display text-2xl font-semibold">You might also like</h2>
                <div class="mt-6 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
                    @foreach ($related as $p)
                        <x-product-card :product="$p" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
</x-layouts.store>
