<x-layouts.app :title="'Admin · '.$order->number">
    <div class="mb-2 flex flex-wrap items-center gap-3">
        <h1 class="text-2xl font-semibold">Order {{ $order->number }}</h1>
        <x-status :value="$order->status" />
    </div>
    <p class="mb-6 text-sm text-slate-500">
        {{ $order->user->name }} · PaymentIntent <code>{{ $order->stripe_payment_intent_id ?? '—' }}</code> · Charge <code>{{ $order->stripe_charge_id ?? '—' }}</code> · transfer_group <code>{{ $order->transfer_group }}</code>
    </p>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card"><p class="text-sm text-slate-500">Customer paid</p><p class="text-2xl font-semibold">@money($order->total)</p></div>
        <div class="card"><p class="text-sm text-slate-500">Refunded</p><p class="text-2xl font-semibold">@money($order->amount_refunded)</p></div>
        <div class="card"><p class="text-sm text-slate-500">Still refundable</p><p class="text-2xl font-semibold">@money($order->refundableAmount())</p></div>
    </div>

    <form method="POST" action="{{ route('admin.refunds.store', $order) }}">
        @csrf
        <div class="space-y-6">
            @foreach ($order->sellerOrders as $so)
                <div class="card">
                    <div class="mb-4 flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h2 class="font-medium">{{ $so->seller->store_name }}</h2>
                            <p class="text-xs text-slate-500">Seller order #{{ $so->id }} · {{ $so->seller->stripe_account_id ?? 'no Stripe account' }}</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <x-status :value="$so->status" />
                            <x-status :value="$so->transfer_status" />
                            @if ($so->transfer_status === \App\Enums\TransferStatus::Pending && $order->status->isPaid())
                                <button form="transfer-{{ $so->id }}" class="btn-secondary">Release transfer now</button>
                            @endif
                        </div>
                    </div>

                    <div class="grid gap-6 lg:grid-cols-3">
                        <div class="lg:col-span-2">
                            <table class="table">
                                <thead><tr><th>Item</th><th class="text-right">Unit</th><th class="text-right">Qty</th><th class="text-right">Refunded</th><th class="text-right">Refund qty</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                @foreach ($so->items as $item)
                                    <tr>
                                        <td>{{ $item->product_name }}</td>
                                        <td class="text-right">@money($item->unit_price)</td>
                                        <td class="text-right">{{ $item->quantity }}</td>
                                        <td class="text-right">{{ $item->refunded_quantity }}</td>
                                        <td class="text-right">
                                            @if ($item->refundableQuantity() > 0 && $order->status->isPaid())
                                                <input class="input ml-auto w-20" type="number" name="items[{{ $item->id }}]" min="0" max="{{ $item->refundableQuantity() }}" value="{{ old('items.'.$item->id, 0) }}">
                                            @else — @endif
                                        </td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                            @if ($so->refundableAmount() > 0 && $order->status->isPaid())
                                <div class="mt-3 flex items-center justify-end gap-2 text-sm">
                                    <label for="extra-{{ $so->id }}">Extra partial amount (not tied to an item)</label>
                                    <input class="input w-28" id="extra-{{ $so->id }}" type="number" step="0.01" min="0" name="extra[{{ $so->id }}]" value="{{ old('extra.'.$so->id) }}" placeholder="0.00">
                                </div>
                            @endif
                        </div>

                        <dl class="space-y-1 rounded-md bg-slate-50 p-4 text-sm">
                            <div class="flex justify-between"><dt>Subtotal</dt><dd>@money($so->subtotal)</dd></div>
                            <div class="flex justify-between"><dt>Platform fee ({{ $so->commission_bps / 100 }}%)</dt><dd>@money($so->platform_fee)</dd></div>
                            <div class="flex justify-between"><dt>Seller amount</dt><dd>@money($so->seller_amount)</dd></div>
                            <div class="my-2 border-t"></div>
                            <div class="flex justify-between"><dt>Refunded</dt><dd>@money($so->refunded_amount)</dd></div>
                            <div class="flex justify-between text-slate-500"><dt>… from seller share</dt><dd>@money($so->seller_refunded_amount)</dd></div>
                            <div class="flex justify-between text-slate-500"><dt>… from platform fee</dt><dd>@money($so->platform_fee_refunded)</dd></div>
                            <div class="my-2 border-t"></div>
                            <div class="flex justify-between"><dt>Transferred</dt><dd>@money($so->transferred_amount)</dd></div>
                            <div class="flex justify-between"><dt>Reversed</dt><dd>@money($so->reversed_amount)</dd></div>
                            @if ($so->debt_recovered)
                                <div class="flex justify-between"><dt>Debt withheld</dt><dd>@money($so->debt_recovered)</dd></div>
                            @endif
                            <div class="flex justify-between font-medium"><dt>Seller net now</dt><dd>@money($so->sellerNetRemaining())</dd></div>
                            @if ($so->stripe_transfer_id)
                                <div class="pt-1 text-xs text-slate-500">Transfer <code>{{ $so->stripe_transfer_id }}</code></div>
                            @endif
                            @if ($so->seller->outstanding_debt)
                                <div class="pt-1 text-xs text-rose-700">Seller owes platform @money($so->seller->outstanding_debt)</div>
                            @endif
                        </dl>
                    </div>
                </div>
            @endforeach
        </div>

        @if ($order->status->isPaid() && $order->refundableAmount() > 0)
            <div class="card mt-6 flex flex-wrap items-end gap-4">
                <div class="flex-1">
                    <label class="label" for="reason">Refund reason</label>
                    <input class="input" id="reason" name="reason" value="{{ old('reason') }}" placeholder="e.g. item damaged in transit">
                </div>
                <button class="btn-danger" onclick="return confirm('Issue this refund through Stripe?')">Issue refund</button>
                <p class="w-full text-xs text-slate-500">
                    Pending transfer: the customer is refunded and the seller's future transfer shrinks.
                    Already transferred: the customer is refunded, then the seller's share is pulled back with a Transfer Reversal. If that fails, it is recorded as seller debt.
                </p>
            </div>
        @endif
    </form>

    @foreach ($order->sellerOrders as $so)
        <form id="transfer-{{ $so->id }}" method="POST" action="{{ route('admin.transfers.store', $so) }}" class="hidden">@csrf</form>
    @endforeach

    <h2 class="mt-10 mb-3 text-lg font-medium">Refunds</h2>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>#</th><th>Seller</th><th>Phase</th><th>Status</th><th class="text-right">Amount</th><th class="text-right">Seller / Platform</th><th>Reversal</th><th class="text-right">Debt</th><th>Notes</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($order->refunds as $refund)
                <tr>
                    <td>{{ $refund->id }}<div class="text-xs text-slate-500">{{ $refund->created_at->format('M j H:i') }}</div></td>
                    <td>{{ $order->sellerOrders->firstWhere('id', $refund->seller_order_id)->seller->store_name }}</td>
                    <td><x-status :value="$refund->phase" /></td>
                    <td><x-status :value="$refund->status" /></td>
                    <td class="text-right">@money($refund->amount)</td>
                    <td class="text-right">@money($refund->seller_portion) / @money($refund->platform_portion)</td>
                    <td><x-status :value="$refund->reversal_status" />@if ($refund->reversal_amount) <span class="text-xs">@money($refund->reversal_amount)</span>@endif</td>
                    <td class="text-right">@money($refund->debt_amount)</td>
                    <td class="text-xs">
                        {{ $refund->items->map(fn ($ri) => $ri->quantity.'× '.$ri->orderItem->product_name)->implode(', ') }}
                        @if ($refund->reason)<div>{{ $refund->reason }}</div>@endif
                        @if ($refund->failure_message)<div class="text-rose-700">{{ $refund->failure_message }}</div>@endif
                        <div class="text-slate-400">{{ $refund->stripe_refund_id }} {{ $refund->stripe_reversal_id }}</div>
                    </td>
                </tr>
            @empty
                <tr><td colspan="9" class="text-slate-500">No refunds.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>

    <h2 class="mt-10 mb-3 text-lg font-medium">Ledger</h2>
    @include('admin.ledger._table', ['entries' => $order->ledgerEntries->sortBy('id'), 'showOrder' => false])
</x-layouts.app>
