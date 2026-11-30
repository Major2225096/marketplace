<x-layouts.dashboard title="Products" subtitle="What you sell on Hearth & Hand">
    <x-slot:actions>
        <a href="{{ route('seller.products.create') }}" class="btn-brand btn-sm"><x-icon name="plus" class="size-4" /> New product</a>
    </x-slot:actions>

    <div class="card overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Product</th><th class="text-right">Price</th><th class="text-right">Stock</th><th>Rating</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($products as $product)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $product->imageUrl() }}" alt="" class="size-12 rounded-xl object-cover">
                                    <div>
                                        <p class="font-medium">{{ $product->name }}</p>
                                        <p class="text-xs text-stone-500">{{ $product->category?->name ?? 'Uncategorised' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="text-right">@money($product->price)</td>
                            <td class="text-right {{ $product->stock <= 10 ? 'font-medium text-brand-700' : '' }}">{{ $product->stock }}</td>
                            <td>@if ($product->reviews_count)<x-stars :rating="$product->rating" :count="$product->reviews_count" size="size-3" />@else<span class="text-stone-400">-</span>@endif</td>
                            <td><span class="badge {{ $product->is_active ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">{{ $product->is_active ? 'Live' : 'Hidden' }}</span></td>
                            <td class="text-right whitespace-nowrap">
                                <a href="{{ route('seller.products.edit', $product) }}" class="btn-secondary btn-sm">Edit</a>
                                @if ($product->is_active)
                                    <form method="POST" action="{{ route('seller.products.destroy', $product) }}" class="inline">@csrf @method('DELETE') <button class="btn-secondary btn-sm">Hide</button></form>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-stone-500">No products yet. <a href="{{ route('seller.products.create') }}" class="link">Add your first</a>.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $products->links() }}</div>
</x-layouts.dashboard>
