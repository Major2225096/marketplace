<x-layouts.app title="Admin · Sellers">
    <h1 class="mb-6 text-2xl font-semibold">Sellers</h1>
    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Store</th><th>Owner</th><th>Stripe account</th><th>Transfers</th><th>Payouts</th><th class="text-right">Commission</th><th class="text-right">Products</th><th class="text-right">Owes platform</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @foreach ($sellers as $seller)
                <tr>
                    <td>{{ $seller->store_name }}</td>
                    <td>{{ $seller->user->email }}</td>
                    <td class="text-xs">{{ $seller->stripe_account_id ?? '—' }}</td>
                    <td>{{ $seller->transfers_enabled ? 'Active' : 'No' }}</td>
                    <td>{{ $seller->payouts_enabled ? 'Active' : 'No' }}</td>
                    <td class="text-right">{{ $seller->commission_bps / 100 }}%</td>
                    <td class="text-right">{{ $seller->products_count }}</td>
                    <td class="text-right {{ $seller->outstanding_debt ? 'text-rose-700 font-medium' : '' }}">@money($seller->outstanding_debt)</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
</x-layouts.app>
