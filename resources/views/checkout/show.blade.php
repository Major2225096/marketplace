<x-layouts.store title="Checkout">
    @push('head')
        <script src="https://js.stripe.com/v3/"></script>
    @endpush

    <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6">
        <a href="{{ route('cart.index') }}" class="inline-flex items-center gap-1 text-sm text-stone-500 hover:text-ink"><x-icon name="arrow-left" class="size-4" /> Back to basket</a>
        <h1 class="mt-3 font-display text-4xl font-semibold">Checkout</h1>

        <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_420px]">
            <div class="card">
                <h2 class="flex items-center gap-2 font-semibold"><x-icon name="card" /> Payment</h2>
                <form id="payment-form" class="mt-6 space-y-5">
                    <div id="payment-element" class="min-h-40"></div>
                    <button id="submit" class="btn-brand w-full py-3.5 text-base">
                        <x-icon name="shield-check" /> Pay @money($order->total)
                    </button>
                    <p id="payment-message" class="hidden rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800"></p>
                </form>
                <div class="mt-6 rounded-xl bg-violet-50 p-4 text-sm text-violet-900 ring-1 ring-violet-200">
                    <p class="font-semibold">Stripe test mode</p>
                    <p class="mt-1">Use card <code class="rounded bg-white px-1.5 py-0.5">4242 4242 4242 4242</code>, any future expiry date and any CVC. No real money moves.</p>
                </div>
            </div>

            <aside class="card self-start">
                <h2 class="font-semibold">Order {{ $order->number }}</h2>
                <div class="mt-4 space-y-5">
                    @foreach ($order->sellerOrders as $sellerOrder)
                        <div>
                            <p class="text-xs font-semibold tracking-wide text-stone-500 uppercase">{{ $sellerOrder->seller->store_name }}</p>
                            @foreach ($order->items->where('seller_order_id', $sellerOrder->id) as $item)
                                <div class="mt-2 flex items-center gap-3 text-sm">
                                    <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-11 rounded-lg object-cover">
                                    <span class="flex-1">{{ $item->product_name }} <span class="text-stone-500">× {{ $item->quantity }}</span></span>
                                    <span>@money($item->line_total)</span>
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
                <div class="mt-6 flex justify-between border-t border-stone-200 pt-4 text-lg font-semibold"><span>Total</span><span>@money($order->total)</span></div>
            </aside>
        </div>
    </div>

    <script>
        const stripe = Stripe(@js($publishableKey));
        const elements = stripe.elements({
            clientSecret: @js($clientSecret),
            appearance: { theme: 'stripe', variables: { colorPrimary: '#c24f23', borderRadius: '12px', fontFamily: 'Instrument Sans, system-ui, sans-serif' } },
        });
        elements.create('payment', { layout: 'tabs' }).mount('#payment-element');

        document.getElementById('payment-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const button = document.getElementById('submit');
            button.disabled = true;
            const { error } = await stripe.confirmPayment({
                elements,
                confirmParams: { return_url: @js(route('checkout.complete', $order)) },
            });
            const message = document.getElementById('payment-message');
            message.textContent = error.message;
            message.classList.remove('hidden');
            button.disabled = false;
        });
    </script>
</x-layouts.store>
