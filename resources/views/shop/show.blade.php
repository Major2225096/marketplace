<x-layouts.app :title="$product->name">
    <div class="card max-w-2xl">
        <h1 class="text-2xl font-semibold">{{ $product->name }}</h1>
        <p class="text-sm text-slate-500">Sold by {{ $product->seller->store_name }}</p>
        <p class="mt-4 whitespace-pre-line text-slate-700">{{ $product->description }}</p>
        <p class="mt-4 text-xl font-semibold">@money($product->price)</p>
        <p class="text-sm text-slate-500">{{ $product->stock }} in stock</p>
        <form method="POST" action="{{ route('cart.store', $product) }}" class="mt-4 flex items-end gap-3">
            @csrf
            <div>
                <label class="label" for="quantity">Quantity</label>
                <input class="input w-24" id="quantity" type="number" name="quantity" value="1" min="1" max="{{ $product->stock }}">
            </div>
            <button class="btn">Add to cart</button>
        </form>
    </div>
</x-layouts.app>
