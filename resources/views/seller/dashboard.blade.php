<x-layouts.dashboard :title="$seller->store_name" subtitle="Your studio at a glance, last 30 days">
    <x-slot:actions>
        @if ($seller->slug)
            <a href="{{ route('makers.show', $seller) }}" class="btn-secondary btn-sm"><x-icon name="external" class="size-4" /> Public page</a>
        @endif
    </x-slot:actions>

    {{-- Stripe Connect status --}}
    @if ($seller->hasDemoAccount() || ! $seller->canReceiveTransfers())
        <div class="mb-5 flex flex-wrap items-center gap-4 rounded-2xl bg-gradient-to-r from-violet-600 to-indigo-600 p-5 text-white">
            <span class="grid size-11 place-items-center rounded-xl bg-white/15"><x-icon name="banknotes" class="size-6" /></span>
            <div class="min-w-0 flex-1">
                <p class="font-semibold">{{ $seller->hasDemoAccount() ? 'Your studio uses a simulated payout account' : 'Connect Stripe to get paid' }}</p>
                <p class="text-sm text-violet-100">
                    {{ $seller->hasDemoAccount()
                        ? 'Your history was generated with a simulated account. Connect a real Stripe test account to receive payouts for new orders.'
                        : ($seller->stripe_account_id ? 'Stripe needs a few more details before transfers can be switched on.' : 'Set up a Stripe Express account. It takes about two minutes.') }}
                </p>
            </div>
            <form method="POST" action="{{ route('seller.onboarding.start') }}">@csrf
                <button class="inline-flex items-center gap-2 rounded-full bg-white px-5 py-2.5 text-sm font-semibold text-violet-700 hover:bg-violet-50">
                    {{ $seller->stripe_account_id && ! $seller->hasDemoAccount() ? 'Continue onboarding' : 'Connect with Stripe' }} <x-icon name="arrow-right" class="size-4" />
                </button>
            </form>
        </div>
    @else
        <div class="mb-5 flex items-center gap-3 rounded-2xl bg-emerald-50 px-5 py-3 text-sm text-emerald-900 ring-1 ring-emerald-200">
            <x-icon name="check-circle" class="text-emerald-600" /> Stripe connected (<code>{{ $seller->stripe_account_id }}</code>). Payouts are sent automatically 7 days after dispatch.
        </div>
    @endif

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Sales" :value="\App\Support\Money::format($summary['gmv'])" icon="chart" tone="brand" :hint="$summary['orders'].' orders'" />
        <x-stat label="Your earnings" :value="\App\Support\Money::format($summary['seller_net'])" icon="banknotes" tone="good" :hint="'After '.($seller->commission_bps / 100).'% commission and refunds'" />
        <x-stat label="Awaiting payout" :value="\App\Support\Money::format($summary['awaiting_payout'])" icon="clock" tone="warn" hint="Released 7 days after dispatch" />
        <x-stat label="Owed to platform" :value="\App\Support\Money::format($seller->outstanding_debt)" icon="scale" :tone="$seller->outstanding_debt ? 'bad' : 'default'" hint="Netted from your next payout" />
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <h2 class="font-semibold">Daily sales and earnings</h2>
            <div class="mt-4 h-64">
                <canvas data-chart="{{ json_encode(['type' => 'bar', 'labels' => $daily['labels'], 'series' => [
                    ['label' => 'Your earnings', 'data' => $daily['net'], 'color' => '#c24f23'],
                ]]) }}"></canvas>
            </div>
        </div>
        <div class="card p-0">
            <div class="flex items-center justify-between px-6 pt-5">
                <h2 class="font-semibold">Ready to dispatch</h2>
                <span class="badge bg-amber-50 text-amber-800">{{ $toFulfil->count() }}</span>
            </div>
            <ul class="mt-3 divide-y divide-stone-100">
                @forelse ($toFulfil as $so)
                    <li class="flex items-center gap-3 px-6 py-3">
                        <div class="min-w-0 flex-1">
                            <a href="{{ route('seller.orders.show', $so) }}" class="text-sm font-medium hover:text-brand-700">{{ $so->order->number }}</a>
                            <p class="truncate text-xs text-stone-500">{{ $so->order->user->name }} · {{ $so->items->sum('quantity') }} {{ str('item')->plural($so->items->sum('quantity')) }} · {{ $so->order->paid_at?->diffForHumans() }}</p>
                        </div>
                        <form method="POST" action="{{ route('seller.orders.fulfil', $so) }}">@csrf <button class="btn btn-sm"><x-icon name="truck" class="size-4" /> Dispatch</button></form>
                    </li>
                @empty
                    <li class="px-6 py-8 text-center text-sm text-stone-500"><x-icon name="check-circle" class="mx-auto mb-2 size-8 text-emerald-500" /> All caught up</li>
                @endforelse
            </ul>
        </div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="card p-0 xl:col-span-2">
            <h2 class="px-6 pt-5 font-semibold">Payouts</h2>
            <p class="px-6 text-xs text-stone-500">Stripe transfers to your connected account</p>
            <div class="mt-3 overflow-x-auto">
                <table class="table">
                    <thead><tr><th>Order</th><th>Sent</th><th>Status</th><th class="text-right">Transferred</th><th class="text-right">Reversed</th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @foreach ($upcoming as $so)
                            <tr class="bg-amber-50/40">
                                <td><a href="{{ route('seller.orders.show', $so) }}" class="font-medium hover:text-brand-700">{{ $so->order->number }}</a></td>
                                <td class="text-stone-600">due {{ $so->transfer_eligible_at->format('j M') }}</td>
                                <td><x-status :value="$so->transfer_status" /></td>
                                <td class="text-right">@money($so->sellerNetRemaining())</td>
                                <td class="text-right text-stone-400">-</td>
                            </tr>
                        @endforeach
                        @forelse ($payouts as $so)
                            <tr>
                                <td><a href="{{ route('seller.orders.show', $so) }}" class="font-medium hover:text-brand-700">{{ $so->order->number }}</a></td>
                                <td class="text-stone-600">{{ $so->transferred_at?->format('j M') }}</td>
                                <td><x-status :value="$so->transfer_status" /></td>
                                <td class="text-right font-medium">@money($so->transferred_amount)@if ($so->debt_recovered)<span class="block text-xs text-rose-700">@money($so->debt_recovered) withheld</span>@endif</td>
                                <td class="text-right {{ $so->reversed_amount ? 'text-orange-700' : 'text-stone-400' }}">@money($so->reversed_amount)</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="py-8 text-center text-stone-500">No payouts yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="card">
            <h2 class="font-semibold">Refunds on your orders</h2>
            <div class="mt-4 space-y-3 text-sm">
                <div class="flex items-center justify-between rounded-xl bg-sky-50 px-4 py-3"><span>Before payout <span class="block text-xs text-stone-500">taken from your pending payout</span></span><span class="font-semibold">{{ $refunds['before']['count'] }} · @money($refunds['before']['amount'])</span></div>
                <div class="flex items-center justify-between rounded-xl bg-orange-50 px-4 py-3"><span>After payout <span class="block text-xs text-stone-500">reversed from a transfer</span></span><span class="font-semibold">{{ $refunds['after']['count'] }} · @money($refunds['after']['amount'])</span></div>
            </div>
            <h3 class="mt-6 text-sm font-semibold">Top products</h3>
            <ul class="mt-2 space-y-2">
                @foreach ($topProducts as $p)
                    <li class="flex items-center gap-3 text-sm">
                        <img src="{{ $p->imageUrl() }}" alt="" class="size-9 rounded-lg object-cover">
                        <span class="flex-1 truncate">{{ $p->name }}</span>
                        <x-stars :rating="$p->rating" size="size-3" />
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</x-layouts.dashboard>
