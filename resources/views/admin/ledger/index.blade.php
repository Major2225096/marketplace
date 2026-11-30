<x-layouts.app title="Admin · Ledger">
    <h1 class="mb-2 text-2xl font-semibold">Ledger</h1>
    <p class="mb-6 text-sm text-slate-500">Every money movement, from the platform balance's point of view. Platform fee, debt and debt-recovered rows are bookkeeping, not cash movements.</p>
    @include('admin.ledger._table', ['entries' => $entries, 'showOrder' => true])
    <div class="mt-4">{{ $entries->links() }}</div>
</x-layouts.app>
