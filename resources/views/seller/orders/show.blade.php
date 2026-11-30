<x-layouts.app :title="$sellerOrder->order->number">
    <div class="mb-6 flex items-center gap-3">
        <h1 class="text-2xl font-semibold">Order {{ $sellerOrder->order->number }}</h1>
        <x-status :value="$sellerOrder->status" />
        @if ($sellerOrder->status === \App\Enums\SellerOrderStatus::Paid)
            <form method="POST" action="{{ route('seller.orders.fulfil', $sellerOrder) }}">@csrf <button class="btn">Mark as fulfilled</button></form>
        @endif
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <div class="card">
            <h2 class="mb-2 font-medium">Items for {{ $sellerOrder->order->user->name }}</h2>
            @foreach ($sellerOrder->items as $item)
                <div class="flex justify-between text-sm">
                    <span>{{ $item->quantity }} × {{ $item->product_name }} @if ($item->refunded_quantity)<span class="text-sky-700">({{ $item->refunded_quantity }} refunded)</span>@endif</span>
                    <span>@money($item->line_total)</span>
                </div>
            @endforeach
        </div>
        <div class="card text-sm">
            <h2 class="mb-2 font-medium">Payout</h2>
            <div class="flex justify-between"><span>Subtotal</span><span>@money($sellerOrder->subtotal)</span></div>
            <div class="flex justify-between"><span>Platform fee ({{ $sellerOrder->commission_bps / 100 }}%)</span><span>-@money($sellerOrder->platform_fee)</span></div>
            <div class="flex justify-between"><span>Refunds (your share)</span><span>-@money($sellerOrder->seller_refunded_amount)</span></div>
            <div class="mt-2 flex justify-between border-t pt-2 font-semibold"><span>Net</span><span>@money($sellerOrder->sellerNetRemaining())</span></div>
            <div class="mt-4 flex justify-between"><span>Transfer</span><x-status :value="$sellerOrder->transfer_status" /></div>
            @if ($sellerOrder->transfer_eligible_at && $sellerOrder->transfer_status === \App\Enums\TransferStatus::Pending)
                <p class="mt-1 text-slate-500">Releases after {{ $sellerOrder->transfer_eligible_at->toDayDateTimeString() }}</p>
            @endif
            @if ($sellerOrder->transferred_amount || $sellerOrder->debt_recovered)
                <div class="flex justify-between"><span>Transferred</span><span>@money($sellerOrder->transferred_amount)</span></div>
                <div class="flex justify-between"><span>Reversed</span><span>-@money($sellerOrder->reversed_amount)</span></div>
                @if ($sellerOrder->debt_recovered)
                    <div class="flex justify-between text-rose-700"><span>Withheld for earlier debt</span><span>@money($sellerOrder->debt_recovered)</span></div>
                @endif
            @endif
        </div>
    </div>
</x-layouts.app>
