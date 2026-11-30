<x-layouts.app title="Pay">
    @push('head')
        <script src="https://js.stripe.com/v3/"></script>
    @endpush

    <div class="grid gap-8 md:grid-cols-2">
        <div class="card">
            <h1 class="mb-4 text-xl font-semibold">Order {{ $order->number }}</h1>
            @foreach ($order->sellerOrders as $sellerOrder)
                <div class="mb-4">
                    <h2 class="text-sm font-medium text-slate-500">{{ $sellerOrder->seller->store_name }}</h2>
                    @foreach ($order->items->where('seller_order_id', $sellerOrder->id) as $item)
                        <div class="flex justify-between text-sm">
                            <span>{{ $item->quantity }} × {{ $item->product_name }}</span>
                            <span>@money($item->line_total)</span>
                        </div>
                    @endforeach
                </div>
            @endforeach
            <div class="flex justify-between border-t pt-3 font-semibold">
                <span>Total</span><span>@money($order->total)</span>
            </div>
        </div>

        <div class="card">
            <form id="payment-form" class="space-y-4">
                <div id="payment-element"></div>
                <button id="submit" class="btn w-full">Pay @money($order->total)</button>
                <p id="payment-message" class="hidden text-sm text-rose-700"></p>
                <p class="text-xs text-slate-500">Test card: 4242 4242 4242 4242, any future date, any CVC.</p>
            </form>
        </div>
    </div>

    <script>
        const stripe = Stripe(@js($publishableKey));
        const elements = stripe.elements({ clientSecret: @js($clientSecret) });
        elements.create('payment').mount('#payment-element');

        document.getElementById('payment-form').addEventListener('submit', async (e) => {
            e.preventDefault();
            const button = document.getElementById('submit');
            button.disabled = true;

            const { error } = await stripe.confirmPayment({
                elements,
                confirmParams: { return_url: @js(route('checkout.complete', $order)) },
            });

            // Only reached on an immediate error; otherwise Stripe redirects to return_url.
            const message = document.getElementById('payment-message');
            message.textContent = error.message;
            message.classList.remove('hidden');
            button.disabled = false;
        });
    </script>
</x-layouts.app>
