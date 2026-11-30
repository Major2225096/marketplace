<x-layouts.store :title="$maker->store_name" :description="$maker->tagline">
    <section class="relative">
        <img src="{{ $maker->bannerUrl() }}" alt="" class="h-72 w-full object-cover sm:h-96">
        <div class="absolute inset-0 bg-gradient-to-t from-ink/85 via-ink/30 to-transparent"></div>
        <div class="absolute inset-x-0 bottom-0">
            <div class="mx-auto max-w-7xl px-4 pb-10 text-white sm:px-6">
                <p class="flex items-center gap-1 text-sm text-stone-200"><x-icon name="map-pin" class="size-4" /> {{ $maker->location }}@if ($maker->founded_year) · Making since {{ $maker->founded_year }}@endif</p>
                <h1 class="mt-2 font-display text-4xl font-semibold sm:text-5xl">{{ $maker->store_name }}</h1>
                <p class="mt-2 text-lg text-stone-200">{{ $maker->tagline }}</p>
            </div>
        </div>
    </section>

    <div class="mx-auto max-w-7xl px-4 sm:px-6">
        <div class="grid gap-10 py-12 lg:grid-cols-3">
            <div class="lg:col-span-2">
                <h2 class="font-display text-2xl font-semibold">About the studio</h2>
                <p class="mt-4 text-lg leading-relaxed text-stone-700">{{ $maker->bio }}</p>
                <p class="mt-4 text-sm text-stone-500">Run by {{ $maker->user->name }}.</p>
            </div>
            <dl class="card grid grid-cols-3 gap-4 self-start text-center lg:grid-cols-1 lg:text-left">
                <div><dt class="text-xs tracking-wide text-stone-500 uppercase">Rating</dt><dd class="mt-1 flex items-center gap-2 font-display text-2xl font-semibold lg:justify-start">{{ $rating ?: '-' }} @if($rating)<x-stars :rating="$rating" size="size-3.5" />@endif</dd></div>
                <div><dt class="text-xs tracking-wide text-stone-500 uppercase">Reviews</dt><dd class="mt-1 font-display text-2xl font-semibold">{{ $reviewCount }}</dd></div>
                <div><dt class="text-xs tracking-wide text-stone-500 uppercase">Products</dt><dd class="mt-1 font-display text-2xl font-semibold">{{ $products->count() }}</dd></div>
            </dl>
        </div>

        <h2 class="font-display text-2xl font-semibold">Shop {{ $maker->store_name }}</h2>
        <div class="mt-6 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
            @forelse ($products as $product)
                <x-product-card :product="$product" />
            @empty
                <p class="text-stone-500">No products listed yet.</p>
            @endforelse
        </div>

        @if ($reviews->isNotEmpty())
            <h2 class="mt-20 font-display text-2xl font-semibold">Recent reviews</h2>
            <div class="mt-6 grid gap-6 md:grid-cols-3">
                @foreach ($reviews as $review)
                    <figure class="card">
                        <x-stars :rating="$review->rating" />
                        <p class="mt-3 font-semibold">{{ $review->title }}</p>
                        <blockquote class="mt-1 text-sm text-stone-600">{{ $review->body }}</blockquote>
                        <figcaption class="mt-4 text-xs text-stone-500">{{ $review->author_name }} on <a href="{{ route('shop.show', $review->product) }}" class="link">{{ $review->product->name }}</a></figcaption>
                    </figure>
                @endforeach
            </div>
        @endif
    </div>
</x-layouts.store>
