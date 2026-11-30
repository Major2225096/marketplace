<div class="overflow-x-auto">
    <table class="table">
        <thead><tr><th>When</th>@if ($showOrder)<th>Order</th><th>Maker</th>@endif<th>Entry</th><th>Description</th><th>Stripe object</th><th class="text-right">Amount</th></tr></thead>
        <tbody class="divide-y divide-stone-100">
            @forelse ($entries as $entry)
                @php
                    $tone = match ($entry->type->value) {
                        'charge', 'transfer_reversal' => 'bg-emerald-50 text-emerald-700',
                        'transfer', 'transfer_restored' => 'bg-stone-100 text-stone-700',
                        'refund' => 'bg-sky-50 text-sky-700',
                        'seller_debt', 'refund_failed' => 'bg-rose-50 text-rose-700',
                        default => 'bg-amber-50 text-amber-800',
                    };
                @endphp
                <tr>
                    <td class="whitespace-nowrap text-stone-600">{{ $entry->created_at->format('j M, H:i') }}</td>
                    @if ($showOrder)
                        <td>@if ($entry->order)<a class="link" href="{{ route('admin.orders.show', $entry->order) }}">{{ $entry->order->number }}</a>@endif</td>
                        <td class="text-stone-600">{{ $entry->seller?->store_name }}</td>
                    @endif
                    <td><span class="badge {{ $tone }}">{{ $entry->type->label() }}</span></td>
                    <td class="text-stone-600">{{ $entry->description }}</td>
                    <td class="max-w-40 truncate font-mono text-xs text-stone-400">{{ $entry->stripe_object_id }}</td>
                    <td class="text-right font-mono font-medium {{ $entry->amount < 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $entry->amount > 0 ? '+' : '' }}@money($entry->amount)</td>
                </tr>
            @empty
                <tr><td colspan="7" class="py-8 text-center text-stone-500">No entries.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
