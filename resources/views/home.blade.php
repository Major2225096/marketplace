<x-layouts.store>
    {{-- Hero --}}
    <section class="relative overflow-hidden">
        <img src="{{ asset('images/hero.jpg') }}" alt="" class="absolute inset-0 size-full object-cover">
        <div class="absolute inset-0 bg-gradient-to-r from-ink/90 via-ink/65 to-ink/10"></div>
        <div class="relative mx-auto max-w-7xl px-4 py-24 sm:px-6 sm:py-32 lg:py-40">
            <p class="eyebrow text-brand-300">Independent British makers</p>
            <h1 class="mt-4 max-w-2xl font-display text-4xl leading-[1.05] font-semibold text-white sm:text-6xl">Made by hand.<br>Paid to the maker.</h1>
            <p class="mt-6 max-w-xl text-lg leading-relaxed text-stone-200">
                Ceramics from Cornwall, coffee from Bristol, linen from Yorkshire, all in one basket.
                You pay once, and each maker is paid their share directly.
            </p>
            <div class="mt-10 flex flex-wrap gap-3">
                <a href="{{ route('shop.index') }}" class="btn-brand px-7 py-3 text-base">Shop the collection <x-icon name="arrow-right" class="size-4" /></a>
                <a href="{{ route('makers.index') }}" class="inline-flex items-center gap-2 rounded-full border border-white/30 px-7 py-3 text-base font-semibold text-white backdrop-blur hover:bg-white/10">Meet the makers</a>
            </div>
            <dl class="mt-14 flex flex-wrap gap-x-12 gap-y-4 text-white">
                <div><dt class="text-xs tracking-wide text-stone-300 uppercase">Makers</dt><dd class="font-display text-3xl font-semibold">{{ $stats['makers'] }}</dd></div>
                <div><dt class="text-xs tracking-wide text-stone-300 uppercase">Handmade products</dt><dd class="font-display text-3xl font-semibold">{{ $stats['products'] }}</dd></div>
                <div><dt class="text-xs tracking-wide text-stone-300 uppercase">Average rating</dt><dd class="flex items-center gap-2 font-display text-3xl font-semibold">{{ $stats['rating'] }} <x-stars :rating="$stats['rating']" /></dd></div>
            </dl>
        </div>
    </section>

    {{-- Trust bar --}}
    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto grid max-w-7xl gap-6 px-4 py-8 sm:grid-cols-2 sm:px-6 lg:grid-cols-4">
            @foreach ([
                ['store', 'Shop many makers', 'One basket and one checkout across every studio'],
                ['banknotes', 'Makers paid directly', 'Each maker gets their share through Stripe Connect'],
                ['refund', '30-day returns', 'Refunds handled for you, even across makers'],
                ['truck', 'Tracked UK delivery', 'Free on orders over £50'],
            ] as [$icon, $title, $text])
                <div class="flex gap-4">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" class="size-6" /></span>
                    <div><p class="font-semibold">{{ $title }}</p><p class="text-sm text-stone-500">{{ $text }}</p></div>
                </div>
            @endforeach
        </div>
    </section>

    {{-- Categories --}}
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Browse</p>
                <h2 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Shop by category</h2>
            </div>
            <a href="{{ route('shop.index') }}" class="link hidden text-sm sm:inline">View everything →</a>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-4 md:grid-cols-4">
            @foreach ($categories as $cat)
                <a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="group relative aspect-[4/3] overflow-hidden rounded-2xl">
                    <img src="{{ $cat->products->first()?->imageUrl() }}" alt="" loading="lazy" class="absolute inset-0 size-full object-cover transition duration-500 group-hover:scale-105">
                    <div class="absolute inset-0 bg-gradient-to-t from-ink/80 via-ink/20 to-transparent"></div>
                    <div class="absolute inset-x-0 bottom-0 p-4 text-white">
                        <p class="font-display text-xl font-semibold">{{ $cat->name }}</p>
                        <p class="text-xs text-stone-200">{{ $cat->products_count }} products</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Bestsellers --}}
    <section class="mx-auto max-w-7xl px-4 pt-20 sm:px-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">Loved by customers</p>
                <h2 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Bestsellers</h2>
            </div>
            <a href="{{ route('shop.index', ['sort' => 'rating']) }}" class="link hidden text-sm sm:inline">Top rated →</a>
        </div>
        <div class="mt-8 grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-4">
            @foreach ($featured as $product)
                <x-product-card :product="$product" />
            @endforeach
        </div>
    </section>

    {{-- How the money moves --}}
    <section class="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
        <div class="overflow-hidden rounded-3xl bg-ink text-white">
            <div class="grid gap-10 p-8 sm:p-12 lg:grid-cols-5">
                <div class="lg:col-span-2">
                    <p class="eyebrow text-brand-300">Fair by design</p>
                    <h2 class="mt-3 font-display text-3xl font-semibold sm:text-4xl">One payment, split fairly between makers</h2>
                    <p class="mt-4 leading-relaxed text-stone-300">
                        When you buy from three makers, you pay once. Your payment is split per maker.
                        A small marketplace commission is kept, and each maker's share is sent to their own Stripe account once their order ships.
                    </p>
                    <a href="{{ route('about') }}" class="mt-6 inline-flex items-center gap-2 font-semibold text-brand-300 hover:text-brand-200">How payments and refunds work <x-icon name="arrow-right" class="size-4" /></a>
                </div>
                <ol class="grid gap-4 sm:grid-cols-3 lg:col-span-3">
                    @foreach ([
                        ['card', '1. You pay once', 'One secure Stripe payment covers the whole basket, whichever makers it includes.'],
                        ['swap', '2. Split per maker', 'Each maker\'s share and the platform commission are worked out for every line.'],
                        ['banknotes', '3. Makers get paid', 'After dispatch and a short returns window, each maker receives a Stripe transfer.'],
                    ] as [$icon, $t, $d])
                        <li class="rounded-2xl bg-white/5 p-5 ring-1 ring-white/10">
                            <x-icon :name="$icon" class="size-7 text-brand-300" />
                            <p class="mt-4 font-semibold">{{ $t }}</p>
                            <p class="mt-1 text-sm leading-relaxed text-stone-400">{{ $d }}</p>
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </section>

    {{-- Makers --}}
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6">
        <div class="flex items-end justify-between gap-4">
            <div>
                <p class="eyebrow">The people behind it</p>
                <h2 class="mt-2 font-display text-3xl font-semibold sm:text-4xl">Meet our makers</h2>
            </div>
            <a href="{{ route('makers.index') }}" class="link hidden text-sm sm:inline">All makers →</a>
        </div>
        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($makers as $maker)
                <a href="{{ route('makers.show', $maker) }}" class="group overflow-hidden rounded-2xl border border-stone-200 bg-white transition hover:-translate-y-1 hover:shadow-lg">
                    <div class="aspect-[16/9] overflow-hidden"><img src="{{ $maker->bannerUrl() }}" alt="" loading="lazy" class="size-full object-cover transition duration-500 group-hover:scale-105"></div>
                    <div class="p-5">
                        <p class="font-display text-lg font-semibold">{{ $maker->store_name }}</p>
                        <p class="mt-1 flex items-center gap-1 text-xs text-stone-500"><x-icon name="map-pin" class="size-3.5" /> {{ $maker->location }} · since {{ $maker->founded_year }}</p>
                        <p class="mt-3 text-sm text-stone-600">{{ $maker->tagline }}</p>
                    </div>
                </a>
            @endforeach
        </div>
    </section>

    {{-- Reviews --}}
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6">
        <p class="eyebrow text-center">Kind words</p>
        <h2 class="mt-2 text-center font-display text-3xl font-semibold sm:text-4xl">What customers say</h2>
        <div class="mt-10 grid gap-6 md:grid-cols-3">
            @foreach ($reviews as $review)
                <figure class="card flex flex-col">
                    <x-stars :rating="$review->rating" />
                    <blockquote class="mt-4 flex-1 font-display text-lg leading-relaxed text-stone-800">“{{ $review->body }}”</blockquote>
                    <figcaption class="mt-6 flex items-center gap-3 border-t border-stone-100 pt-4 text-sm">
                        <img src="{{ $review->product->imageUrl() }}" alt="" class="size-10 rounded-lg object-cover">
                        <span><span class="block font-medium">{{ $review->author_name }}</span><span class="text-stone-500">on {{ $review->product->name }}</span></span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </section>

    {{-- Sell CTA --}}
    <section class="mx-auto max-w-7xl px-4 pt-24 sm:px-6">
        <div class="flex flex-col items-start justify-between gap-6 rounded-3xl bg-brand-50 p-8 ring-1 ring-brand-100 sm:p-12 md:flex-row md:items-center">
            <div>
                <h2 class="font-display text-3xl font-semibold">Are you a maker?</h2>
                <p class="mt-2 max-w-xl text-stone-600">Open a studio in minutes. Connect a Stripe account and we'll send your earnings straight to it, minus a simple commission. No monthly fees.</p>
            </div>
            <a href="{{ route('register') }}" class="btn-brand shrink-0 px-7 py-3">Start selling</a>
        </div>
    </section>
</x-layouts.store>
