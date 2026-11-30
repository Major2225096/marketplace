<x-layouts.app :title="$product->exists ? 'Edit product' : 'New product'">
    <div class="card max-w-xl">
        <h1 class="mb-6 text-xl font-semibold">{{ $product->exists ? 'Edit product' : 'New product' }}</h1>
        <form method="POST" action="{{ $product->exists ? route('seller.products.update', $product) : route('seller.products.store') }}" class="space-y-4">
            @csrf
            @if ($product->exists) @method('PUT') @endif
            <div>
                <label class="label" for="name">Name</label>
                <input class="input" id="name" name="name" value="{{ old('name', $product->name) }}" required>
            </div>
            <div>
                <label class="label" for="description">Description</label>
                <textarea class="input" id="description" name="description" rows="4">{{ old('description', $product->description) }}</textarea>
            </div>
            <div class="grid grid-cols-2 gap-3">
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
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $product->is_active))> Visible in shop
            </label>
            <button class="btn">Save</button>
        </form>
    </div>
</x-layouts.app>
