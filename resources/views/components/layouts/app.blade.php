<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Marketplace' }} · {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="min-h-screen bg-slate-50 font-sans text-slate-900 antialiased">
    <nav class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3">
            <div class="flex items-center gap-6">
                <a href="{{ route('shop.index') }}" class="text-lg font-semibold text-indigo-600">Marketplace</a>
                <a href="{{ route('shop.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Shop</a>
                @auth
                    <a href="{{ route('orders.index') }}" class="text-sm text-slate-600 hover:text-slate-900">My orders</a>
                    @if (auth()->user()->isSeller())
                        <a href="{{ route('seller.dashboard') }}" class="text-sm text-slate-600 hover:text-slate-900">Seller dashboard</a>
                        <a href="{{ route('seller.products.index') }}" class="text-sm text-slate-600 hover:text-slate-900">My products</a>
                    @endif
                    @if (auth()->user()->isAdmin())
                        <a href="{{ route('admin.orders.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Admin orders</a>
                        <a href="{{ route('admin.sellers.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Sellers</a>
                        <a href="{{ route('admin.ledger.index') }}" class="text-sm text-slate-600 hover:text-slate-900">Ledger</a>
                    @endif
                @endauth
            </div>
            <div class="flex items-center gap-4 text-sm">
                <a href="{{ route('cart.index') }}" class="text-slate-600 hover:text-slate-900">Cart ({{ $cartCount }})</a>
                @auth
                    <span class="text-slate-500">{{ auth()->user()->name }} · {{ auth()->user()->role->value }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf <button class="text-slate-600 hover:text-slate-900">Log out</button></form>
                @else
                    <a href="{{ route('login') }}" class="text-slate-600 hover:text-slate-900">Log in</a>
                    <a href="{{ route('register') }}" class="btn">Register</a>
                @endauth
            </div>
        </div>
    </nav>

    <main class="mx-auto max-w-6xl px-4 py-8">
        @if (session('status'))
            <div class="mb-6 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="mb-6 rounded-md border border-rose-200 bg-rose-50 px-4 py-3 text-sm text-rose-800">
                <ul class="list-inside list-disc">
                    @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                </ul>
            </div>
        @endif

        {{ $slot }}
    </main>
</body>
</html>
