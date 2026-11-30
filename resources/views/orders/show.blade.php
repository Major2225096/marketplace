<x-layouts.store :title="'Order '.$order->number">
    <div class="mx-auto max-w-5xl px-4 py-12 sm:px-6">
        <a href="{{ route('orders.index') }}" class="inline-flex items-center gap-1 text-sm text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> All orders</a>
        <div class="mt-3 flex flex-wrap items-center gap-3">
            <h1 class="font-display text-4xl font-semibold">Order {{ $order->number }}</h1>
            <x-status :value="$order->status" />
        </div>
        <p class="mt-1 text-stone-500">Placed {{ $order->created_at->format('l j F Y, H:i') }}</p>

        @if (in_array($order->status, [\App\Enums\OrderStatus::AwaitingPayment, \App\Enums\OrderStatus::PaymentFailed], true) && ! $order->is_demo)
            <div class="mt-6 flex items-center justify-between gap-4 rounded-2xl bg-amber-50 p-4 ring-1 ring-amber-200">
                <p class="text-sm text-amber-900">This order hasn't been paid yet.</p>
                <a href="{{ route('checkout.show', $order) }}" class="btn-brand btn-sm">Complete payment</a>
            </div>
        @endif

        <div class="mt-8 grid gap-8 lg:grid-cols-[1fr_300px]">
            <div class="space-y-5">
                @foreach ($order->sellerOrders as $sellerOrder)
                    <section class="card p-0">
                        <header class="flex items-center justify-between gap-3 border-b border-stone-100 px-6 py-4">
                            <a href="{{ route('makers.show', $sellerOrder->seller) }}" class="font-semibold hover:text-brand-700">{{ $sellerOrder->seller->store_name }}</a>
                            @php
                                $step = match (true) {
                                    $sellerOrder->status === \App\Enums\SellerOrderStatus::Refunded => 'Refunded',
                                    $sellerOrder->fulfilled_at !== null => 'Dispatched '.$sellerOrder->fulfilled_at->format('j M'),
                                    $order->status->isPaid() => 'Being made ready',
                                    default => 'Awaiting payment',
                                };
                            @endphp
                            <span class="flex items-center gap-1.5 text-sm text-stone-600"><x-icon name="truck" class="size-4" /> {{ $step }}</span>
                        </header>
                        <ul class="divide-y divide-stone-100">
                            @foreach ($sellerOrder->items as $item)
                                <li class="flex items-center gap-4 px-6 py-4">
                                    <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-16 rounded-xl object-cover">
                                    <div class="flex-1">
                                        <p class="font-medium">{{ $item->product_name }}</p>
                                        <p class="text-sm text-stone-500">Qty {{ $item->quantity }}
                                            @if ($item->refunded_quantity)<span class="text-sky-700">· {{ $item->refunded_quantity }} refunded</span>@endif
                                        </p>
                                    </div>
                                    <span class="font-medium">@money($item->line_total)</span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            <aside class="space-y-5">
                <div class="card">
                    <h2 class="font-semibold">Payment</h2>
                    <dl class="mt-3 space-y-2 text-sm">
                        <div class="flex justify-between"><dt class="text-stone-500">Paid</dt><dd>@money($order->total)</dd></div>
                        <div class="flex justify-between"><dt class="text-stone-500">Refunded</dt><dd class="text-sky-700">-@money($order->amount_refunded)</dd></div>
                        <div class="flex justify-between border-t border-stone-200 pt-2 font-semibold"><dt>Net</dt><dd>@money($order->total - $order->amount_refunded)</dd></div>
                    </dl>
                </div>
                @if ($order->shipping_name)
                    <div class="card text-sm">
                        <h2 class="font-semibold">Delivery address</h2>
                        <p class="mt-2 text-stone-600">{{ $order->shipping_name }}<br>{{ $order->shipping_line1 }}<br>{{ $order->shipping_city }} {{ $order->shipping_postcode }}</p>
                    </div>
                @endif
                @if ($order->refunds->isNotEmpty())
                    <div class="card text-sm">
                        <h2 class="font-semibold">Refunds</h2>
                        <ul class="mt-3 space-y-3">
                            @foreach ($order->refunds as $refund)
                                <li class="flex items-start justify-between gap-3">
                                    <span><span class="block">{{ $refund->reason ?: 'Refund' }}</span><span class="text-xs text-stone-500">{{ $refund->created_at->format('j M Y') }}</span></span>
                                    <span class="text-right"><span class="block font-medium">@money($refund->amount)</span><x-status :value="$refund->status" /></span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif
            </aside>
        </div>
    </div>
</x-layouts.store>
