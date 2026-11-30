<x-layouts.app title="My products">
    <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-semibold">My products</h1>
        <a href="{{ route('seller.products.create') }}" class="btn">New product</a>
    </div>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Name</th><th class="text-right">Price</th><th class="text-right">Stock</th><th>Status</th><th></th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($products as $product)
                <tr>
                    <td>{{ $product->name }}</td>
                    <td class="text-right">@money($product->price)</td>
                    <td class="text-right">{{ $product->stock }}</td>
                    <td>{{ $product->is_active ? 'Active' : 'Hidden' }}</td>
                    <td class="flex justify-end gap-2">
                        <a href="{{ route('seller.products.edit', $product) }}" class="btn-secondary">Edit</a>
                        @if ($product->is_active)
                            <form method="POST" action="{{ route('seller.products.destroy', $product) }}">@csrf @method('DELETE') <button class="btn-secondary">Hide</button></form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-slate-500">No products yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $products->links() }}</div>
</x-layouts.app>
