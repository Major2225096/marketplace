<x-layouts.app title="My orders">
    <h1 class="mb-6 text-2xl font-semibold">My orders</h1>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Order</th><th>Date</th><th>Status</th><th class="text-right">Total</th><th class="text-right">Refunded</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <tr>
                    <td><a class="text-indigo-600" href="{{ route('orders.show', $order) }}">{{ $order->number }}</a></td>
                    <td>{{ $order->created_at->toFormattedDateString() }}</td>
                    <td><x-status :value="$order->status" /></td>
                    <td class="text-right">@money($order->total)</td>
                    <td class="text-right">@money($order->amount_refunded)</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-slate-500">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.app>
