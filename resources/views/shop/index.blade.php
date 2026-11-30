<x-layouts.store :title="$category?->name ?? ($q ? 'Search: '.$q : 'Shop all')">
    <div class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6">
            <nav class="flex items-center gap-1 text-xs text-stone-500">
                <a href="{{ route('home') }}" class="hover:text-ink">Home</a><x-icon name="chevron-right" class="size-3" />
                <a href="{{ route('shop.index') }}" class="hover:text-ink">Shop</a>
                @if ($category)<x-icon name="chevron-right" class="size-3" /><span class="text-ink">{{ $category->name }}</span>@endif
            </nav>
            <h1 class="mt-3 font-display text-4xl font-semibold">{{ $category?->name ?? ($q ? 'Results for “'.$q.'”' : 'Shop all') }}</h1>
            <p class="mt-2 text-stone-500">{{ $category?->blurb ?? 'Everything from our independent makers, each piece made in small batches.' }}</p>
        </div>
    </div>

    <div class="mx-auto max-w-7xl px-4 py-10 sm:px-6 lg:grid lg:grid-cols-[220px_1fr] lg:gap-10">
        <aside class="mb-8 lg:mb-0">
            <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">Categories</p>
            <ul class="mt-3 flex flex-wrap gap-2 lg:block lg:space-y-1">
                <li><a href="{{ route('shop.index', array_filter(['q' => $q ?: null, 'sort' => request('sort')])) }}" class="flex justify-between rounded-lg px-3 py-1.5 text-sm {{ ! $category ? 'bg-ink text-white' : 'hover:bg-stone-200/60' }}">All <span class="opacity-60">{{ $categories->sum('products_count') }}</span></a></li>
                @foreach ($categories as $cat)
                    <li><a href="{{ route('shop.index', array_filter(['category' => $cat->slug, 'q' => $q ?: null, 'sort' => request('sort')])) }}"
                           class="flex justify-between gap-3 rounded-lg px-3 py-1.5 text-sm {{ $category?->is($cat) ? 'bg-ink text-white' : 'hover:bg-stone-200/60' }}">{{ $cat->name }} <span class="opacity-60">{{ $cat->products_count }}</span></a></li>
                @endforeach
            </ul>
        </aside>

        <div>
            <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                <p class="text-sm text-stone-500">{{ $products->total() }} {{ str('product')->plural($products->total()) }}</p>
                <form class="flex items-center gap-2 text-sm">
                    @if ($category)<input type="hidden" name="category" value="{{ $category->slug }}">@endif
                    @if ($q)<input type="hidden" name="q" value="{{ $q }}">@endif
                    <label for="sort" class="text-stone-500">Sort</label>
                    <select id="sort" name="sort" onchange="this.form.submit()" class="input w-auto rounded-full py-1.5">
                        @foreach (['' => 'Featured', 'rating' => 'Top rated', 'newest' => 'Newest', 'price_asc' => 'Price: low to high', 'price_desc' => 'Price: high to low'] as $value => $label)
                            <option value="{{ $value }}" @selected(request('sort', '') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </form>
            </div>

            @if ($products->isEmpty())
                <div class="card py-16 text-center">
                    <x-icon name="search" class="mx-auto size-10 text-stone-300" />
                    <p class="mt-4 font-medium">Nothing matches that search</p>
                    <a href="{{ route('shop.index') }}" class="link mt-2 inline-block text-sm">Clear filters</a>
                </div>
            @else
                <div class="grid grid-cols-2 gap-x-5 gap-y-10 md:grid-cols-3">
                    @foreach ($products as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
                <div class="mt-12">{{ $products->links() }}</div>
            @endif
        </div>
    </div>
</x-layouts.store>
