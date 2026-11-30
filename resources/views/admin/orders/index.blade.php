<x-layouts.dashboard title="Orders" subtitle="Every customer payment, split per maker">
    <div class="mb-5 flex flex-wrap items-center gap-3">
        <div class="flex flex-wrap gap-2 text-sm">
            <a href="{{ route('admin.orders.index', array_filter(['q' => $q ?: null])) }}" class="rounded-full px-3 py-1.5 font-medium {{ ! $status ? 'bg-ink text-white' : 'bg-white text-stone-600 ring-1 ring-stone-200 hover:ring-stone-300' }}">All <span class="opacity-60">{{ $counts->sum() }}</span></a>
            @foreach (\App\Enums\OrderStatus::cases() as $s)
                @if ($counts[$s->value] ?? 0)
                    <a href="{{ route('admin.orders.index', array_filter(['status' => $s->value, 'q' => $q ?: null])) }}" class="rounded-full px-3 py-1.5 font-medium {{ $status === $s ? 'bg-ink text-white' : 'bg-white text-stone-600 ring-1 ring-stone-200 hover:ring-stone-300' }}">{{ $s->label() }} <span class="opacity-60">{{ $counts[$s->value] }}</span></a>
                @endif
            @endforeach
        </div>
        <form class="relative ml-auto w-full sm:w-72">
            @if ($status)<input type="hidden" name="status" value="{{ $status->value }}">@endif
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
            <input name="q" value="{{ $q }}" placeholder="Order, customer or maker…" class="input rounded-full pl-10">
        </form>
    </div>

    <div class="card overflow-hidden p-0">
        @include('admin.orders._table', ['orders' => $orders])
    </div>
    <div class="mt-5">{{ $orders->links() }}</div>
</x-layouts.dashboard>
