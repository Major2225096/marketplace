<x-layouts.store title="My orders">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <h1 class="font-display text-4xl font-semibold">My orders</h1>

        <div class="mt-8 space-y-4">
            @forelse ($orders as $order)
                <a href="{{ route('orders.show', $order) }}" class="card flex flex-wrap items-center gap-6 transition hover:border-stone-300 hover:shadow-sm">
                    <div class="flex -space-x-3">
                        @foreach ($order->items->take(3) as $item)
                            <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-14 rounded-xl border-2 border-white object-cover">
                        @endforeach
                    </div>
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold">{{ $order->number }}</p>
                        <p class="text-sm text-stone-500">{{ $order->created_at->format('j M Y') }} · {{ $order->items->sum('quantity') }} items from {{ $order->sellerOrders->count() }} {{ str('maker')->plural($order->sellerOrders->count()) }}</p>
                    </div>
                    <x-status :value="$order->status" />
                    <div class="text-right">
                        <p class="font-semibold">@money($order->total)</p>
                        @if ($order->amount_refunded)<p class="text-xs text-sky-700">-@money($order->amount_refunded) refunded</p>@endif
                    </div>
                    <x-icon name="chevron-right" class="text-stone-400" />
                </a>
            @empty
                <div class="card py-16 text-center">
                    <x-icon name="cube" class="mx-auto size-12 text-stone-300" />
                    <p class="mt-4 font-medium">No orders yet</p>
                    <a href="{{ route('shop.index') }}" class="btn-brand mt-6">Start shopping</a>
                </div>
            @endforelse
        </div>
        <div class="mt-8">{{ $orders->links() }}</div>
    </div>
</x-layouts.store>
