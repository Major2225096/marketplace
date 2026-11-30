<div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>Order</th><th>Customer</th><th>Makers</th><th>Status</th><th>Payouts</th><th class="text-right">Total</th><th class="text-right">Refunded</th></tr></thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($orders as $order)
                <tr class="cursor-pointer" onclick="window.location='{{ route('admin.orders.show', $order) }}'">
                    <td>
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-ink hover:text-brand-700">{{ $order->number }}</a>
                        <p class="text-xs text-stone-500">{{ $order->created_at->format('j M, H:i') }} @if(! $order->is_demo)<span class="badge ml-1 bg-violet-50 px-1.5 text-[10px] text-violet-700">LIVE</span>@endif</p>
                    </td>
                    <td><p>{{ $order->user->name }}</p><p class="text-xs text-stone-500">{{ $order->shipping_city }}</p></td>
                    <td class="max-w-56 truncate text-stone-600">{{ $order->sellerOrders->pluck('seller.store_name')->implode(', ') }}</td>
                    <td><x-status :value="$order->status" /></td>
                    <td>
                        <div class="flex gap-1">
                            @foreach ($order->sellerOrders as $so)
                                @php $c = match ($so->transfer_status->value) { 'transferred' => 'bg-emerald-500', 'pending' => 'bg-amber-400', 'partially_reversed', 'reversed' => 'bg-orange-500', default => 'bg-stone-300' }; @endphp
                                <span class="size-2.5 rounded-full {{ $c }}" title="{{ $so->seller->store_name }}: {{ $so->transfer_status->label() }}"></span>
                            @endforeach
                        </div>
                    </td>
                    <td class="text-right font-medium">@money($order->total)</td>
                    <td class="text-right {{ $order->amount_refunded ? 'text-sky-700' : 'text-stone-400' }}">@money($order->amount_refunded)</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-10 text-center text-stone-500">No orders match.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
