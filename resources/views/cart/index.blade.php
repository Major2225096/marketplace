<x-layouts.app title="Cart">
    <h1 class="mb-2 text-2xl font-semibold">Your cart</h1>
    <p class="mb-6 text-sm text-slate-500">You pay once. The payment is then split between the sellers below.</p>

    @if ($groups->isEmpty())
        <p class="text-slate-500">Your cart is empty. <a href="{{ route('shop.index') }}" class="text-indigo-600">Browse the shop</a>.</p>
    @else
        <div class="space-y-6">
            @foreach ($groups as $rows)
                @php $seller = $rows->first()['product']->seller; @endphp
                <div class="card">
                    <h2 class="mb-3 font-medium">{{ $seller->store_name }}</h2>
                    <table class="table">
                        <tbody class="divide-y divide-slate-100">
                        @foreach ($rows as $row)
                            <tr>
                                <td>{{ $row['product']->name }}</td>
                                <td>@money($row['product']->price)</td>
                                <td>
                                    <form method="POST" action="{{ route('cart.update', $row['product']) }}" class="flex gap-2">
                                        @csrf @method('PATCH')
                                        <input class="input w-20" type="number" name="quantity" value="{{ $row['quantity'] }}" min="0" max="{{ $row['product']->stock }}">
                                        <button class="btn-secondary">Update</button>
                                    </form>
                                </td>
                                <td class="text-right font-medium">@money($row['line_total'])</td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                </div>
            @endforeach
        </div>

        <div class="mt-6 flex items-center justify-end gap-6">
            <span class="text-lg">Total: <strong>@money($total)</strong></span>
            @auth
                <form method="POST" action="{{ route('checkout.store') }}">@csrf <button class="btn">Checkout</button></form>
            @else
                <a href="{{ route('login') }}" class="btn">Log in to checkout</a>
            @endauth
        </div>
    @endif
</x-layouts.app>
