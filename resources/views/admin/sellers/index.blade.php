<x-layouts.dashboard title="Makers" subtitle="Connected accounts, commission and balances">
    <div class="card overflow-hidden p-0">
        <div class="overflow-x-auto">
            <table class="table">
                <thead><tr><th>Maker</th><th>Stripe account</th><th>Capabilities</th><th class="text-right">Commission</th><th class="text-right">Products</th><th class="text-right">Owes platform</th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @foreach ($sellers as $seller)
                        <tr>
                            <td>
                                <div class="flex items-center gap-3">
                                    <img src="{{ $seller->bannerUrl() }}" alt="" class="size-10 rounded-lg object-cover">
                                    <div>
                                        <a href="{{ route('makers.show', $seller) }}" class="font-medium hover:text-brand-700">{{ $seller->store_name }}</a>
                                        <p class="text-xs text-stone-500">{{ $seller->user->name }} · {{ $seller->user->email }}</p>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <code class="text-xs">{{ $seller->stripe_account_id ?? '-' }}</code>
                                @if ($seller->hasDemoAccount())<span class="mt-1 block text-xs text-stone-500">Simulated account. Onboard to go live.</span>@endif
                            </td>
                            <td class="space-x-1">
                                <span class="badge {{ $seller->transfers_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">Transfers</span>
                                <span class="badge {{ $seller->payouts_enabled ? 'bg-emerald-50 text-emerald-700' : 'bg-stone-100 text-stone-500' }}">Payouts</span>
                            </td>
                            <td class="text-right">{{ $seller->commission_bps / 100 }}%</td>
                            <td class="text-right">{{ $seller->products_count }}</td>
                            <td class="text-right font-medium {{ $seller->outstanding_debt ? 'text-rose-700' : 'text-stone-400' }}">@money($seller->outstanding_debt)</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.dashboard>
