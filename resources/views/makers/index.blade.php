<x-layouts.store title="Our makers">
    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-14 sm:px-6">
            <p class="eyebrow">The people behind every piece</p>
            <h1 class="mt-3 max-w-2xl font-display text-4xl font-semibold sm:text-5xl">Our makers</h1>
            <p class="mt-4 max-w-2xl text-lg text-stone-600">Independent studios from Cornwall to the Highlands. Every one is vetted, makes by hand in small batches, and is paid directly for every sale.</p>
        </div>
    </section>

    <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-2">
        @foreach ($makers as $maker)
            <article class="group overflow-hidden rounded-3xl border border-stone-200 bg-white">
                <a href="{{ route('makers.show', $maker) }}" class="relative block aspect-[16/7] overflow-hidden">
                    <img src="{{ $maker->bannerUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink/70 to-transparent"></div>
                    <div class="absolute bottom-4 left-5 text-white">
                        <h2 class="font-display text-2xl font-semibold">{{ $maker->store_name }}</h2>
                        <p class="flex items-center gap-1 text-sm text-stone-200"><x-icon name="map-pin" class="size-4" /> {{ $maker->location ?? 'United Kingdom' }}</p>
                    </div>
                </a>
                <div class="p-6">
                    <p class="font-medium text-stone-800">{{ $maker->tagline }}</p>
                    <p class="mt-2 line-clamp-2 text-sm text-stone-600">{{ $maker->bio }}</p>
                    <div class="mt-5 flex items-center justify-between">
                        <div class="flex -space-x-3">
                            @foreach ($maker->products->take(4) as $p)
                                <img src="{{ $p->imageUrl() }}" alt="" class="size-11 rounded-full border-2 border-white object-cover">
                            @endforeach
                        </div>
                        <a href="{{ route('makers.show', $maker) }}" class="link text-sm">{{ $maker->products_count }} products →</a>
                    </div>
                </div>
            </article>
        @endforeach
    </div>
</x-layouts.store>
