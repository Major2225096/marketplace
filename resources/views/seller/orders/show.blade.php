<x-layouts.dashboard :title="'Order '.$sellerOrder->order->number" :subtitle="'Placed '.$sellerOrder->order->created_at->format('j M Y, H:i')">
    <x-slot:actions>
        @if ($sellerOrder->status === \App\Enums\SellerOrderStatus::Paid)
            <form method="POST" action="{{ route('seller.orders.fulfil', $sellerOrder) }}">@csrf <button class="btn btn-sm"><x-icon name="truck" class="size-4" /> Mark as dispatched</button></form>
        @endif
    </x-slot:actions>

    <div class="grid gap-5 lg:grid-cols-3">
        <div class="card p-0 lg:col-span-2">
            <div class="flex items-center justify-between px-6 pt-5">
                <h2 class="font-semibold">Items</h2>
                <x-status :value="$sellerOrder->status" />
            </div>
            <ul class="mt-3 divide-y divide-stone-100">
                @foreach ($sellerOrder->items as $item)
                    <li class="flex items-center gap-4 px-6 py-4">
                        <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-14 rounded-xl object-cover">
                        <div class="flex-1">
                            <p class="font-medium">{{ $item->product_name }}</p>
                            <p class="text-sm text-stone-500">@money($item->unit_price) × {{ $item->quantity }} @if ($item->refunded_quantity)<span class="text-sky-700">· {{ $item->refunded_quantity }} refunded</span>@endif</p>
                        </div>
                        <span class="font-medium">@money($item->line_total)</span>
                    </li>
                @endforeach
            </ul>
            @if ($sellerOrder->order->shipping_name)
                <div class="border-t border-stone-100 px-6 py-4 text-sm">
                    <p class="font-semibold">Ship to</p>
                    <p class="text-stone-600">{{ $sellerOrder->order->shipping_name }}, {{ $sellerOrder->order->shipping_line1 }}, {{ $sellerOrder->order->shipping_city }} {{ $sellerOrder->order->shipping_postcode }}</p>
                </div>
            @endif
        </div>

        <div class="card">
            <h2 class="font-semibold">Your payout</h2>
            <dl class="mt-4 space-y-2 text-sm">
                <div class="flex justify-between"><dt class="text-stone-500">Sale</dt><dd>@money($sellerOrder->subtotal)</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Commission ({{ $sellerOrder->commission_bps / 100 }}%)</dt><dd>-@money($sellerOrder->platform_fee)</dd></div>
                <div class="flex justify-between"><dt class="text-stone-500">Refunds (your share)</dt><dd>-@money($sellerOrder->seller_refunded_amount)</dd></div>
                <div class="flex justify-between border-t border-stone-200 pt-2 font-semibold"><dt>Net</dt><dd>@money($sellerOrder->sellerNetRemaining())</dd></div>
            </dl>
            <div class="mt-5 rounded-xl bg-stone-50 p-4 text-sm ring-1 ring-stone-200">
                <div class="flex items-center justify-between"><span>Transfer</span><x-status :value="$sellerOrder->transfer_status" /></div>
                @if ($sellerOrder->transferred_at)
                    <p class="mt-2 text-stone-600">@money($sellerOrder->transferred_amount) sent {{ $sellerOrder->transferred_at->format('j M Y') }}</p>
                @elseif ($sellerOrder->transfer_eligible_at)
                    <p class="mt-2 text-stone-600">Releases {{ $sellerOrder->transfer_eligible_at->format('j M Y') }}</p>
                @else
                    <p class="mt-2 text-stone-600">Dispatch the order to start the 7-day payout window.</p>
                @endif
                @if ($sellerOrder->reversed_amount)<p class="text-orange-700">@money($sellerOrder->reversed_amount) reversed for refunds</p>@endif
                @if ($sellerOrder->debt_recovered)<p class="text-rose-700">@money($sellerOrder->debt_recovered) withheld for an earlier balance</p>@endif
            </div>
        </div>
    </div>

    @if ($sellerOrder->refunds->isNotEmpty())
        <div class="card mt-5 p-0">
            <h2 class="px-6 pt-5 font-semibold">Refunds</h2>
            <table class="table mt-3">
                <thead><tr><th>When</th><th>Stage</th><th>Reason</th><th class="text-right">Customer refund</th><th class="text-right">Your share</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($sellerOrder->refunds as $refund)
                        <tr>
                            <td>{{ $refund->created_at->format('j M Y') }}</td>
                            <td><x-status :value="$refund->phase" /></td>
                            <td class="text-stone-600">{{ $refund->reason }}</td>
                            <td class="text-right">@money($refund->amount)</td>
                            <td class="text-right font-medium">-@money($refund->seller_portion)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</x-layouts.dashboard>
