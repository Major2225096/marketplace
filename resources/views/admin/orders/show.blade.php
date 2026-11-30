<x-layouts.dashboard :title="'Order '.$order->number" :subtitle="$order->user->name.' · '.$order->created_at->format('j M Y, H:i')">
    <x-slot:actions>
        <a href="{{ route('admin.orders.index') }}" class="btn-secondary btn-sm"><x-icon name="arrow-left" class="size-4" /> Orders</a>
    </x-slot:actions>

    {{-- Source + identifiers --}}
    <div class="mb-5 flex flex-wrap items-center gap-3 text-sm">
        <x-status :value="$order->status" />
        @if ($order->is_demo)
            <span class="badge bg-stone-200 text-stone-700" title="Seeded showcase history. Uses the same services with a simulated gateway.">Simulated history</span>
        @else
            <span class="badge bg-violet-50 text-violet-700 ring-1 ring-violet-600/20 ring-inset">Live Stripe test order</span>
        @endif
        <span class="text-stone-500">PaymentIntent <code class="text-xs">{{ $order->stripe_payment_intent_id ?? '-' }}</code></span>
        <span class="text-stone-500">Charge <code class="text-xs">{{ $order->stripe_charge_id ?? '-' }}</code></span>
        <span class="text-stone-500">transfer_group <code class="text-xs">{{ $order->transfer_group }}</code></span>
    </div>

    {{-- Money flow --}}
    <div class="card">
        <div class="flex items-center justify-between">
            <h2 class="font-semibold">Money flow</h2>
            <span class="text-xs text-stone-500">Separate charges and transfers (Stripe Connect)</span>
        </div>
        <div class="mt-6 grid items-stretch gap-4 lg:grid-cols-[200px_40px_200px_40px_1fr]">
            <div class="flex flex-col justify-center rounded-2xl bg-stone-50 p-5 ring-1 ring-stone-200">
                <p class="flex items-center gap-2 text-xs font-medium text-stone-500"><x-icon name="user" class="size-4" /> Customer paid</p>
                <p class="mt-1 font-display text-3xl font-semibold">@money($order->total)</p>
                @if ($order->amount_refunded)
                    <p class="mt-1 text-sm text-sky-700">-@money($order->amount_refunded) refunded</p>
                @endif
            </div>
            <div class="hidden items-center justify-center text-stone-300 lg:flex"><x-icon name="arrow-right" class="size-7" /></div>
            <div class="flex flex-col justify-center rounded-2xl bg-ink p-5 text-white">
                <p class="flex items-center gap-2 text-xs font-medium text-stone-400"><x-icon name="shield-check" class="size-4" /> Platform keeps</p>
                <p class="mt-1 font-display text-3xl font-semibold">@money($order->sellerOrders->sum(fn ($so) => $so->platform_fee - $so->platform_fee_refunded))</p>
                <p class="mt-1 text-xs text-stone-400">commission, net of refunds</p>
            </div>
            <div class="hidden items-center justify-center text-stone-300 lg:flex"><x-icon name="arrow-right" class="size-7" /></div>
            <div class="space-y-3">
                @foreach ($order->sellerOrders as $so)
                    <div class="flex flex-wrap items-center gap-x-4 gap-y-1 rounded-2xl bg-brand-50/60 px-4 py-3 ring-1 ring-brand-100">
                        <img src="{{ $so->seller->bannerUrl() }}" alt="" class="size-9 rounded-lg object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-semibold">{{ $so->seller->store_name }}</p>
                            <p class="text-xs text-stone-600">@money($so->subtotal) sale · @money($so->platform_fee) fee ({{ $so->commission_bps / 100 }}%) · @money($so->seller_amount) to maker</p>
                        </div>
                        <div class="text-right">
                            <p class="text-sm font-semibold">@money($so->transferred_amount - $so->reversed_amount) <span class="font-normal text-stone-500">paid out</span></p>
                            <x-status :value="$so->transfer_status" />
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    {{-- Per-maker detail + refund form --}}
    <form method="POST" action="{{ route('admin.refunds.store', $order) }}" class="mt-5" x-data="{ total: 0 }">
        @csrf
        <div class="grid gap-5 xl:grid-cols-2">
            @foreach ($order->sellerOrders as $so)
                <section class="card p-0">
                    <header class="flex flex-wrap items-center gap-3 border-b border-stone-100 px-6 py-4">
                        <div class="min-w-0 flex-1">
                            <h3 class="font-semibold">{{ $so->seller->store_name }}</h3>
                            <p class="text-xs text-stone-500">Seller order #{{ $so->id }} · <code>{{ $so->seller->stripe_account_id ?? 'no Stripe account' }}</code></p>
                        </div>
                        <x-status :value="$so->status" />
                        @if ($so->transfer_status === \App\Enums\TransferStatus::Pending && $order->status->isPaid())
                            <button form="transfer-{{ $so->id }}" class="btn-secondary btn-sm"><x-icon name="banknotes" class="size-4" /> Release payout now</button>
                        @endif
                    </header>

                    <table class="table">
                        <thead><tr><th>Item</th><th class="text-right">Price</th><th class="text-right">Qty</th><th class="text-right">Refund</th></tr></thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach ($so->items as $item)
                                <tr>
                                    <td>
                                        <div class="flex items-center gap-3">
                                            <img src="{{ $item->product?->imageUrl() }}" alt="" class="size-10 rounded-lg object-cover">
                                            <span>{{ $item->product_name }} @if ($item->refunded_quantity)<span class="block text-xs text-sky-700">{{ $item->refunded_quantity }} refunded</span>@endif</span>
                                        </div>
                                    </td>
                                    <td class="text-right">@money($item->unit_price)</td>
                                    <td class="text-right">{{ $item->quantity }}</td>
                                    <td class="text-right">
                                        @if ($item->refundableQuantity() > 0 && $order->status->isPaid())
                                            <select name="items[{{ $item->id }}]" class="input ml-auto w-20 py-1.5" aria-label="Refund quantity for {{ $item->product_name }}">
                                                @for ($q = 0; $q <= $item->refundableQuantity(); $q++)<option value="{{ $q }}">{{ $q }}</option>@endfor
                                            </select>
                                        @else <span class="text-stone-400">-</span> @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>

                    <div class="grid gap-4 border-t border-stone-100 px-6 py-4 sm:grid-cols-2">
                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between"><dt class="text-stone-500">Refunded</dt><dd>@money($so->refunded_amount)</dd></div>
                            <div class="flex justify-between text-xs"><dt class="text-stone-500">from maker share</dt><dd>@money($so->seller_refunded_amount)</dd></div>
                            <div class="flex justify-between text-xs"><dt class="text-stone-500">from commission</dt><dd>@money($so->platform_fee_refunded)</dd></div>
                            <div class="flex justify-between pt-1 font-medium"><dt>Maker net now</dt><dd>@money($so->sellerNetRemaining())</dd></div>
                        </dl>
                        <dl class="space-y-1 text-sm">
                            <div class="flex justify-between"><dt class="text-stone-500">Transferred</dt><dd>@money($so->transferred_amount)</dd></div>
                            <div class="flex justify-between"><dt class="text-stone-500">Reversed</dt><dd>@money($so->reversed_amount)</dd></div>
                            @if ($so->debt_recovered)<div class="flex justify-between text-rose-700"><dt>Debt withheld</dt><dd>@money($so->debt_recovered)</dd></div>@endif
                            <div class="flex justify-between text-xs text-stone-500"><dt>Payout</dt><dd>
                                @if ($so->transferred_at) sent {{ $so->transferred_at->format('j M') }}
                                @elseif ($so->transfer_eligible_at) due {{ $so->transfer_eligible_at->format('j M') }}
                                @else awaiting dispatch @endif
                            </dd></div>
                        </dl>
                    </div>

                    @if ($so->refundableAmount() > 0 && $order->status->isPaid())
                        <div class="flex items-center justify-between gap-3 border-t border-stone-100 bg-stone-50/60 px-6 py-3 text-sm">
                            <label for="extra-{{ $so->id }}" class="text-stone-600">Partial amount (goodwill, not tied to an item)</label>
                            <div class="relative w-28">
                                <span class="absolute top-1/2 left-3 -translate-y-1/2 text-stone-400">£</span>
                                <input class="input py-1.5 pl-7" id="extra-{{ $so->id }}" type="number" step="0.01" min="0" max="{{ $so->refundableAmount() / 100 }}" name="extra[{{ $so->id }}]" placeholder="0.00">
                            </div>
                        </div>
                    @endif
                </section>
            @endforeach
        </div>

        @if ($order->status->isPaid() && $order->refundableAmount() > 0)
            <div class="card mt-5 flex flex-wrap items-end gap-4">
                <div class="min-w-64 flex-1">
                    <label class="label" for="reason">Refund reason</label>
                    <input class="input" id="reason" name="reason" placeholder="e.g. Arrived chipped in transit">
                </div>
                <button class="btn-danger" onclick="return confirm('Issue this refund{{ $order->is_demo ? ' (simulated)' : ' through Stripe' }}?')"><x-icon name="refund" class="size-4" /> Issue refund</button>
                <p class="flex w-full items-start gap-2 text-xs text-stone-500">
                    <x-icon name="info" class="size-4" />
                    <span><strong>Payout pending:</strong> the customer is refunded and the maker's upcoming payout shrinks.
                    <strong>Already paid out:</strong> the customer is refunded, then the maker's share is reversed from their Stripe transfer. If that fails, it is recorded as maker debt and netted from their next payout.</span>
                </p>
            </div>
        @endif
    </form>

    @foreach ($order->sellerOrders as $so)
        <form id="transfer-{{ $so->id }}" method="POST" action="{{ route('admin.transfers.store', $so) }}" class="hidden">@csrf</form>
    @endforeach

    {{-- Refund history --}}
    <div class="card mt-5 overflow-hidden p-0">
        <h2 class="px-6 pt-5 pb-3 font-semibold">Refund history</h2>
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>When</th><th>Maker</th><th>Stage</th><th>Status</th><th class="text-right">Amount</th><th class="text-right">Maker / platform</th><th>Reversal</th><th>Details</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse ($order->refunds as $refund)
                        <tr>
                            <td class="whitespace-nowrap">{{ $refund->created_at->format('j M, H:i') }}</td>
                            <td>{{ $order->sellerOrders->firstWhere('id', $refund->seller_order_id)?->seller->store_name }}</td>
                            <td><x-status :value="$refund->phase" /></td>
                            <td><x-status :value="$refund->status" /></td>
                            <td class="text-right font-medium">@money($refund->amount)</td>
                            <td class="text-right text-stone-600">@money($refund->seller_portion) / @money($refund->platform_portion)</td>
                            <td>
                                <x-status :value="$refund->reversal_status" />
                                @if ($refund->reversal_amount)<span class="ml-1 text-xs">@money($refund->reversal_amount)</span>@endif
                                @if ($refund->debt_amount)<span class="mt-1 block text-xs text-rose-700">@money($refund->debt_amount) → maker debt</span>@endif
                            </td>
                            <td class="max-w-64 text-xs text-stone-600">
                                {{ $refund->items->map(fn ($ri) => $ri->quantity.'× '.$ri->orderItem->product_name)->implode(', ') ?: 'Partial amount' }}
                                @if ($refund->reason)<span class="block text-stone-500">“{{ $refund->reason }}”</span>@endif
                                @if ($refund->failure_message)<span class="block text-rose-700">{{ $refund->failure_message }}</span>@endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="py-8 text-center text-stone-500">No refunds on this order.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="card mt-5 overflow-hidden p-0">
        <h2 class="px-6 pt-5 pb-3 font-semibold">Ledger</h2>
        @include('admin.ledger._table', ['entries' => $order->ledgerEntries->sortBy('id'), 'showOrder' => false])
    </div>
</x-layouts.dashboard>
