<x-layouts.app title="Admin · Orders">
    <h1 class="mb-6 text-2xl font-semibold">All orders</h1>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Order</th><th>Customer</th><th>Sellers</th><th>Status</th><th class="text-right">Total</th><th class="text-right">Refunded</th><th>Transfers</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $order)
                <tr>
                    <td><a class="text-indigo-600" href="{{ route('admin.orders.show', $order) }}">{{ $order->number }}</a><div class="text-xs text-slate-500">{{ $order->created_at->diffForHumans() }}</div></td>
                    <td>{{ $order->user->name }}</td>
                    <td>{{ $order->sellerOrders->pluck('seller.store_name')->implode(', ') }}</td>
                    <td><x-status :value="$order->status" /></td>
                    <td class="text-right">@money($order->total)</td>
                    <td class="text-right">@money($order->amount_refunded)</td>
                    <td class="space-x-1">@foreach ($order->sellerOrders as $so)<x-status :value="$so->transfer_status" />@endforeach</td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-slate-500">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.app>
