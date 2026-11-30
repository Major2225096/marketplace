@php
    $change = fn ($v) => $v === null ? null : (($v >= 0 ? '▲ ' : '▼ ').abs($v).'% vs previous '.$days.' days');
@endphp
<x-layouts.dashboard title="Overview" :subtitle="'Marketplace performance, last '.$days.' days'">
    <x-slot:actions>
        <div class="flex rounded-full bg-stone-100 p-1 text-sm">
            @foreach ([7, 30, 90] as $d)
                <a href="{{ route('admin.dashboard', ['days' => $d]) }}" class="rounded-full px-3 py-1 font-medium {{ $days === $d ? 'bg-white shadow-sm' : 'text-stone-500 hover:text-ink' }}">{{ $d }}d</a>
            @endforeach
        </div>
    </x-slot:actions>

    <div class="grid gap-5 sm:grid-cols-2 xl:grid-cols-4">
        <x-stat label="Gross sales (GMV)" :value="\App\Support\Money::format($summary['gmv'])" icon="chart" tone="brand" :hint="$change($summary['gmv_change'])" />
        <x-stat label="Platform revenue" :value="\App\Support\Money::format($summary['platform_revenue'])" icon="banknotes" tone="good" hint="Commission, net of refunds" />
        <x-stat label="Orders" :value="number_format($summary['orders'])" icon="cube" :hint="'Avg. order '.\App\Support\Money::format($summary['aov'])" />
        <x-stat label="Refunded" :value="\App\Support\Money::format($summary['refunded'])" icon="refund" tone="warn" :hint="$summary['gmv'] ? round($summary['refunded'] / $summary['gmv'] * 100, 1).'% of GMV' : null" />
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="card xl:col-span-2">
            <div class="flex items-center justify-between">
                <h2 class="font-semibold">Sales and commission</h2>
                <span class="text-xs text-stone-500">Daily, by payment date</span>
            </div>
            <div class="mt-4 h-72">
                <canvas data-chart="{{ json_encode(['type' => 'line', 'labels' => $daily['labels'], 'series' => [
                    ['label' => 'Gross sales', 'data' => $daily['gmv'], 'color' => '#c24f23'],
                    ['label' => 'Platform revenue', 'data' => $daily['revenue'], 'color' => '#1c1917'],
                ]]) }}"></canvas>
            </div>
        </div>
        <div class="card">
            <h2 class="font-semibold">Sales by category</h2>
            <p class="text-xs text-stone-500">Last 90 days, net of refunds</p>
            <div class="mt-4 h-64">
                <canvas data-chart="{{ json_encode(['type' => 'doughnut', 'labels' => $categoryMix->pluck('name'), 'series' => [['label' => 'Sales', 'data' => $categoryMix->pluck('gmv')]]]) }}"></canvas>
            </div>
        </div>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-3">
        <div class="card">
            <h2 class="font-semibold">Payout pipeline</h2>
            <p class="text-xs text-stone-500">Stripe Connect transfers to makers, all time</p>
            <dl class="mt-5 space-y-4">
                <div class="flex items-center justify-between">
                    <dt class="flex items-center gap-2 text-sm"><span class="size-2.5 rounded-full bg-amber-500"></span> Held, awaiting payout</dt>
                    <dd class="font-semibold">@money($summary['awaiting_payout'])</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="flex items-center gap-2 text-sm"><span class="size-2.5 rounded-full bg-emerald-500"></span> Transferred to makers</dt>
                    <dd class="font-semibold">@money($summary['paid_out'])</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="flex items-center gap-2 text-sm"><span class="size-2.5 rounded-full bg-orange-500"></span> Clawed back by reversal</dt>
                    <dd class="font-semibold">@money($summary['reversed'])</dd>
                </div>
                <div class="flex items-center justify-between">
                    <dt class="flex items-center gap-2 text-sm"><span class="size-2.5 rounded-full bg-rose-500"></span> Owed by makers (debt)</dt>
                    <dd class="font-semibold">@money($sellerDebt->sum('outstanding_debt'))</dd>
                </div>
            </dl>
            <a href="{{ route('admin.ledger.index') }}" class="link mt-6 inline-block text-sm">Open the ledger →</a>
        </div>

        <div class="card">
            <h2 class="font-semibold">Refunds by payout stage</h2>
            <p class="text-xs text-stone-500">How each refund was funded, all time</p>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <div class="rounded-xl bg-sky-50 p-4 ring-1 ring-sky-100">
                    <p class="text-xs font-medium text-sky-800">Before payout</p>
                    <p class="mt-1 font-display text-2xl font-semibold">{{ $refunds['before']['count'] }}</p>
                    <p class="text-xs text-sky-800">@money($refunds['before']['amount']) · payout reduced</p>
                </div>
                <div class="rounded-xl bg-orange-50 p-4 ring-1 ring-orange-100">
                    <p class="text-xs font-medium text-orange-800">After payout</p>
                    <p class="mt-1 font-display text-2xl font-semibold">{{ $refunds['after']['count'] }}</p>
                    <p class="text-xs text-orange-800">@money($refunds['after']['amount']) · transfer reversed</p>
                </div>
            </div>
            <div class="mt-3 flex items-start gap-3 rounded-xl bg-rose-50 p-4 text-sm ring-1 ring-rose-100">
                <x-icon name="warning" class="mt-0.5 text-rose-600" />
                <p class="text-rose-900"><strong>{{ $refunds['failed_reversals'] }}</strong> reversals failed (maker balance too low): @money($refunds['debt']) became maker debt and was recovered from later payouts.</p>
            </div>
        </div>

        <div class="card p-0">
            <div class="px-6 pt-6">
                <h2 class="font-semibold">Top makers</h2>
                <p class="text-xs text-stone-500">By gross sales, last {{ $days }} days</p>
            </div>
            <ul class="mt-3 divide-y divide-stone-100">
                @foreach ($topSellers as $i => $row)
                    <li class="flex items-center gap-3 px-6 py-3">
                        <span class="w-4 text-sm text-stone-400">{{ $i + 1 }}</span>
                        <img src="{{ $row['seller']->bannerUrl() }}" alt="" class="size-9 rounded-lg object-cover">
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-sm font-medium">{{ $row['seller']->store_name }}</p>
                            <p class="text-xs text-stone-500">{{ $row['orders'] }} orders · @money($row['fee']) commission</p>
                        </div>
                        <span class="text-sm font-semibold">@money($row['gmv'])</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    <div class="card mt-5 overflow-hidden p-0">
        <div class="flex items-center justify-between px-6 py-4">
            <h2 class="font-semibold">Recent orders</h2>
            <a href="{{ route('admin.orders.index') }}" class="link text-sm">All orders →</a>
        </div>
        @include('admin.orders._table', ['orders' => $recent])
    </div>
</x-layouts.dashboard>
