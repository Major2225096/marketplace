<x-layouts.dashboard :title="$product->exists ? 'Edit product' : 'New product'">
    <x-slot:actions>
        <a href="{{ route('seller.products.index') }}" class="btn-secondary btn-sm"><x-icon name="arrow-left" class="size-4" /> Products</a>
    </x-slot:actions>

    <form method="POST" action="{{ $product->exists ? route('seller.products.update', $product) : route('seller.products.store') }}" class="grid max-w-5xl gap-5 lg:grid-cols-3">
        @csrf
        @if ($product->exists) @method('PUT') @endif
        <div class="card space-y-5 lg:col-span-2">
            <div>
                <label class="label" for="name">Name</label>
                <input class="input" id="name" name="name" value="{{ old('name', $product->name) }}" required>
            </div>
            <div>
                <label class="label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="6">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="label" for="price">Price ({{ strtoupper(config('marketplace.currency')) }})</label>
                    <input class="input" id="price" name="price" type="number" step="0.01" min="0.50" value="{{ old('price', $product->price ? number_format($product->price / 100, 2, '.', '') : '') }}" required>
                </div>
                <div>
                    <label class="label" for="stock">Stock</label>
                    <input class="input" id="stock" name="stock" type="number" min="0" value="{{ old('stock', $product->stock ?? 0) }}" required>
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300" @checked(old('is_active', $product->is_active))> Visible in the shop
            </label>
            <button class="btn-brand">Save product</button>
        </div>
        <div class="card self-start">
            <p class="text-sm font-semibold">Preview</p>
            <img src="{{ $product->imageUrl() }}" alt="" class="mt-3 aspect-square w-full rounded-xl object-cover">
            <p class="mt-3 text-xs text-stone-500">You keep {{ 100 - auth()->user()->seller->commission_bps / 100 }}% of every sale. Payouts go to your connected Stripe account 7 days after dispatch.</p>
        </div>
    </form>
</x-layouts.dashboard>
