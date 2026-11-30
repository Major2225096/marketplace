<x-layouts.dashboard title="Ledger" subtitle="Every money movement, from the platform balance's point of view">
    <div class="mb-5 flex items-start gap-3 rounded-2xl bg-white p-4 text-sm text-stone-600 ring-1 ring-stone-200">
        <x-icon name="info" class="mt-0.5 text-stone-400" />
        <p>Append-only audit trail. <strong>Charges</strong> and <strong>reversals</strong> add to the platform balance; <strong>transfers</strong> and <strong>refunds</strong> take from it. Platform fee, maker debt and debt-recovered rows are bookkeeping entries, not cash movements.</p>
    </div>
    <div class="card overflow-hidden p-0">
        @include('admin.ledger._table', ['entries' => $entries, 'showOrder' => true])
    </div>
    <div class="mt-5">{{ $entries->links() }}</div>
</x-layouts.dashboard>
