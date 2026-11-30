<div class="card overflow-x-auto p-0">
    <table class="table">
        <thead><tr><th>When</th>@if ($showOrder)<th>Order</th>@endif<th>Type</th><th>Description</th><th>Stripe object</th><th class="text-right">Amount</th></tr></thead>
        <tbody class="divide-y divide-slate-100">
        @forelse ($entries as $entry)
            <tr>
                <td class="whitespace-nowrap">{{ $entry->created_at->format('M j H:i:s') }}</td>
                @if ($showOrder)
                    <td>@if ($entry->order)<a class="text-indigo-600" href="{{ route('admin.orders.show', $entry->order) }}">{{ $entry->order->number }}</a>@endif</td>
                @endif
                <td><span class="badge bg-slate-100 text-slate-700">{{ $entry->type->label() }}</span></td>
                <td>{{ $entry->description }}</td>
                <td class="text-xs text-slate-500">{{ $entry->stripe_object_id }}</td>
                <td class="text-right font-mono {{ $entry->amount < 0 ? 'text-rose-700' : 'text-emerald-700' }}">@money($entry->amount)</td>
            </tr>
        @empty
            <tr><td colspan="6" class="text-slate-500">No entries.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
