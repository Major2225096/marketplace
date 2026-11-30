<x-layouts.store title="Your basket">
    <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6">
        <h1 class="font-display text-4xl font-semibold">Your basket</h1>

        @if ($groups->isEmpty())
            <div class="card mt-8 py-20 text-center">
                <x-icon name="shopping-bag" class="mx-auto size-12 text-stone-300" />
                <p class="mt-4 text-lg font-medium">Your basket is empty</p>
                <p class="mt-1 text-stone-500">Find something made with care.</p>
                <a href="{{ route('shop.index') }}" class="btn-brand mt-6">Browse the shop</a>
            </div>
        @else
            <p class="mt-2 text-stone-500">Items from {{ $groups->count() }} {{ str('maker')->plural($groups->count()) }}. You'll pay once, and each maker is paid their share.</p>

            <div class="mt-8 grid gap-10 lg:grid-cols-[1fr_380px]">
                <div class="space-y-6">
                    @foreach ($groups as $rows)
                        @php $seller = $rows->first()['product']->seller; @endphp
                        <section class="card p-0">
                            <header class="flex items-center gap-3 border-b border-stone-100 px-6 py-4">
                                <img src="{{ $seller->bannerUrl() }}" alt="" class="size-9 rounded-full object-cover">
                                <div>
                                    <a href="{{ route('makers.show', $seller) }}" class="font-semibold hover:text-brand-700">{{ $seller->store_name }}</a>
                                    <p class="text-xs text-stone-500">Ships from {{ $seller->location ?? 'the UK' }}</p>
                                </div>
                            </header>
                            <ul class="divide-y divide-stone-100">
                                @foreach ($rows as $row)
                                    <li class="flex gap-4 px-6 py-5">
                                        <img src="{{ $row['product']->imageUrl() }}" alt="" class="size-20 rounded-xl object-cover">
                                        <div class="flex flex-1 flex-col">
                                            <div class="flex justify-between gap-4">
                                                <a href="{{ route('shop.show', $row['product']) }}" class="font-medium hover:text-brand-700">{{ $row['product']->name }}</a>
                                                <span class="font-semibold">@money($row['line_total'])</span>
                                            </div>
                                            <p class="text-sm text-stone-500">@money($row['product']->price) each</p>
                                            <form method="POST" action="{{ route('cart.update', $row['product']) }}" class="mt-auto flex items-center gap-2 pt-2">
                                                @csrf @method('PATCH')
                                                <select name="quantity" onchange="this.form.submit()" class="input w-20 py-1.5" aria-label="Quantity">
                                                    @for ($q = 0; $q <= min(10, $row['product']->stock); $q++)
                                                        <option value="{{ $q }}" @selected($q === $row['quantity'])>{{ $q === 0 ? 'Remove' : $q }}</option>
                                                    @endfor
                                                </select>
                                            </form>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        </section>
                    @endforeach
                </div>

                <aside class="lg:sticky lg:top-24 lg:self-start">
                    <div class="card">
                        <h2 class="font-semibold">Order summary</h2>
                        <dl class="mt-4 space-y-2 text-sm">
                            <div class="flex justify-between"><dt class="text-stone-500">Subtotal</dt><dd>@money($total)</dd></div>
                            <div class="flex justify-between"><dt class="text-stone-500">Delivery</dt><dd class="text-emerald-700">Free</dd></div>
                            <div class="flex justify-between border-t border-stone-200 pt-3 text-base font-semibold"><dt>Total</dt><dd>@money($total)</dd></div>
                        </dl>

                        <div class="mt-5 rounded-xl bg-stone-50 p-4 text-xs text-stone-600 ring-1 ring-stone-200">
                            <p class="mb-2 flex items-center gap-1.5 font-semibold text-stone-800"><x-icon name="swap" class="size-4" /> How your payment is split</p>
                            @foreach ($groups as $rows)
                                @php
                                    $s = $rows->first()['product']->seller;
                                    $sub = $rows->sum('line_total');
                                    $fee = intdiv($sub * $s->commission_bps + 5000, 10000);
                                @endphp
                                <div class="flex justify-between py-0.5"><span>{{ $s->store_name }}</span><span>@money($sub - $fee)</span></div>
                            @endforeach
                            <div class="flex justify-between border-t border-stone-200 pt-1 mt-1"><span>Marketplace commission</span><span>@money($groups->sum(fn ($rows) => intdiv($rows->sum('line_total') * $rows->first()['product']->seller->commission_bps + 5000, 10000)))</span></div>
                        </div>

                        @auth
                            <form method="POST" action="{{ route('checkout.store') }}" class="mt-5">@csrf
                                <button class="btn-brand w-full py-3 text-base"><x-icon name="shield-check" /> Secure checkout</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn-brand mt-5 w-full py-3 text-base">Log in to check out</a>
                        @endauth
                        <p class="mt-3 text-center text-xs text-stone-500">Payments processed by Stripe (test mode)</p>
                    </div>
                </aside>
            </div>
        @endif
    </div>
</x-layouts.store>
