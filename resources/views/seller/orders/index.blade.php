<x-layouts.dashboard title="Orders" subtitle="Your share of each customer order">
    <div class="mb-5 flex flex-wrap gap-2 text-sm">
        <a href="{{ route('seller.orders.index') }}" class="rounded-full px-3 py-1.5 font-medium {{ ! $status ? 'bg-ink text-white' : 'bg-white text-stone-600 ring-1 ring-stone-200' }}">All</a>
        @foreach (\App\Enums\SellerOrderStatus::cases() as $s)
            <a href="{{ route('seller.orders.index', ['status' => $s->value]) }}" class="rounded-full px-3 py-1.5 font-medium {{ $status === $s ? 'bg-ink text-white' : 'bg-white text-stone-600 ring-1 ring-stone-200' }}">{{ $s->label() }}</a>
        @endforeach
    </div>

    <div class="card overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Order</th><th>Customer</th><th>Status</th><th>Payout</th><th class="text-right">Sale</th><th class="text-right">Your net</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($orders as $so)
                        <tr class="cursor-pointer" onclick="window.location='{{ route('seller.orders.show', $so) }}'">
                            <td><a href="{{ route('seller.orders.show', $so) }}" class="font-medium hover:text-brand-700">{{ $so->order->number }}</a><p class="text-xs text-stone-500">{{ $so->created_at->format('j M, H:i') }}</p></td>
                            <td>{{ $so->order->user->name }}<p class="text-xs text-stone-500">{{ $so->items->sum('quantity') }} items</p></td>
                            <td><x-status :value="$so->status" /></td>
                            <td><x-status :value="$so->transfer_status" /></td>
                            <td class="text-right">@money($so->subtotal)</td>
                            <td class="text-right font-medium">@money($so->sellerNetRemaining())</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-stone-500">No orders yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-5">{{ $orders->links() }}</div>
</x-layouts.dashboard>
