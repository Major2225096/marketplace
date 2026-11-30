<x-layouts.app title="Seller dashboard">
    <h1 class="mb-6 text-2xl font-semibold">{{ $seller->store_name }}</h1>

    <div class="card mb-6">
        <h2 class="mb-2 font-medium">Stripe Connect</h2>
        @if ($seller->canReceiveTransfers())
            <p class="text-sm text-emerald-700">Connected ({{ $seller->stripe_account_id }}). Transfers {{ $seller->transfers_enabled ? 'enabled' : 'disabled' }}, payouts {{ $seller->payouts_enabled ? 'enabled' : 'pending' }}.</p>
        @else
            <p class="mb-3 text-sm text-slate-600">
                {{ $seller->stripe_account_id ? 'Onboarding is incomplete.' : 'Connect a Stripe Express account so we can pay you.' }}
                Customers can't buy your products until this is done.
            </p>
            <form method="POST" action="{{ route('seller.onboarding.start') }}">@csrf
                <button class="btn">{{ $seller->stripe_account_id ? 'Continue onboarding' : 'Connect with Stripe' }}</button>
            </form>
        @endif
    </div>

    <div class="mb-6 grid gap-4 sm:grid-cols-3">
        <div class="card"><p class="text-sm text-slate-500">Awaiting transfer</p><p class="text-2xl font-semibold">@money($stats['pending'])</p></div>
        <div class="card"><p class="text-sm text-slate-500">Transferred (net of reversals)</p><p class="text-2xl font-semibold">@money($stats['transferred'])</p></div>
        <div class="card"><p class="text-sm text-slate-500">Owed to platform</p><p class="text-2xl font-semibold {{ $stats['debt'] ? 'text-rose-700' : '' }}">@money($stats['debt'])</p></div>
    </div>

    <div class="card overflow-x-auto p-0">
        <table class="table">
            <thead><tr><th>Order</th><th>Status</th><th class="text-right">Subtotal</th><th class="text-right">Fee</th><th class="text-right">Your net</th><th class="text-right">Refunded (yours)</th><th>Transfer</th></tr></thead>
            <tbody class="divide-y divide-slate-100">
            @forelse ($orders as $so)
                <tr>
                    <td><a class="text-indigo-600" href="{{ route('seller.orders.show', $so) }}">{{ $so->order->number }}</a></td>
                    <td><x-status :value="$so->status" /></td>
                    <td class="text-right">@money($so->subtotal)</td>
                    <td class="text-right">@money($so->platform_fee)</td>
                    <td class="text-right">@money($so->seller_amount)</td>
                    <td class="text-right">@money($so->seller_refunded_amount)</td>
                    <td><x-status :value="$so->transfer_status" /></td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-slate-500">No orders yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $orders->links() }}</div>
</x-layouts.app>
