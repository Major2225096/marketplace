<x-layouts.app title="Shop">
    <h1 class="mb-6 text-2xl font-semibold">Shop</h1>

    <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @forelse ($products as $product)
            <div class="card flex flex-col">
                <a href="{{ route('shop.show', $product) }}" class="text-lg font-medium hover:text-indigo-600">{{ $product->name }}</a>
                <p class="text-xs text-slate-500">by {{ $product->seller->store_name }}</p>
                <p class="mt-2 line-clamp-3 flex-1 text-sm text-slate-600">{{ $product->description }}</p>
                <div class="mt-4 flex items-center justify-between">
                    <span class="font-semibold">@money($product->price)</span>
                    <form method="POST" action="{{ route('cart.store', $product) }}">
                        @csrf
                        <button class="btn">Add to cart</button>
                    </form>
                </div>
                @unless ($product->seller->canReceiveTransfers())
                    <p class="mt-2 text-xs text-amber-700">Seller is still onboarding with Stripe. Checkout is disabled for this item.</p>
                @endunless
            </div>
        @empty
            <p class="text-slate-500">No products yet.</p>
        @endforelse
    </div>

    <div class="mt-8">{{ $products->links() }}</div>
</x-layouts.app>
