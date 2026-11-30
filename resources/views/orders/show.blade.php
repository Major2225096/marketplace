<x-layouts.app :title="$order->number">
    <div class="mb-6 flex items-center gap-3">
        <h1 class="text-2xl font-semibold">Order {{ $order->number }}</h1>
        <x-status :value="$order->status" />
        @if ($order->status === \App\Enums\OrderStatus::AwaitingPayment || $order->status === \App\Enums\OrderStatus::PaymentFailed)
            <a href="{{ route('checkout.show', $order) }}" class="btn">Complete payment</a>
        @endif
    </div>

    <div class="space-y-4">
        @foreach ($order->sellerOrders as $sellerOrder)
            <div class="card">
                <div class="mb-2 flex items-center justify-between">
                    <h2 class="font-medium">{{ $sellerOrder->seller->store_name }}</h2>
                    <x-status :value="$sellerOrder->status" />
                </div>
                @foreach ($sellerOrder->items as $item)
                    <div class="flex justify-between text-sm">
                        <span>{{ $item->quantity }} × {{ $item->product_name }}
                            @if ($item->refunded_quantity) <span class="text-sky-700">({{ $item->refunded_quantity }} refunded)</span> @endif
                        </span>
                        <span>@money($item->line_total)</span>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>

    <div class="card mt-6 max-w-sm">
        <div class="flex justify-between"><span>Paid</span><span>@money($order->total)</span></div>
        <div class="flex justify-between text-sky-700"><span>Refunded</span><span>-@money($order->amount_refunded)</span></div>
    </div>

    @if ($order->refunds->isNotEmpty())
        <h2 class="mt-8 mb-2 font-medium">Refunds</h2>
        <ul class="space-y-1 text-sm">
            @foreach ($order->refunds as $refund)
                <li>{{ $refund->created_at->toDayDateTimeString() }}: @money($refund->amount) <x-status :value="$refund->status" /> {{ $refund->reason }}</li>
            @endforeach
        </ul>
    @endif
</x-layouts.app>
