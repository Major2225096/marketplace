@props(['title' => 'Dashboard', 'subtitle' => null])
@php
    $user = auth()->user();
    $nav = $user->isAdmin()
        ? [
            ['admin.dashboard', 'Overview', 'chart', 'admin.dashboard'],
            ['admin.orders.index', 'Orders', 'cube', 'admin.orders.*'],
            ['admin.sellers.index', 'Makers', 'store', 'admin.sellers.*'],
            ['admin.ledger.index', 'Ledger', 'scale', 'admin.ledger.*'],
        ]
        : [
            ['seller.dashboard', 'Overview', 'chart', 'seller.dashboard'],
            ['seller.orders.index', 'Orders', 'cube', 'seller.orders.*'],
            ['seller.products.index', 'Products', 'tag', 'seller.products.*'],
        ];
@endphp
<!DOCTYPE html>
<html lang="en-GB" data-currency="{{ strtoupper(config('marketplace.currency')) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Hearth &amp; Hand {{ $user->isAdmin() ? 'Admin' : 'Studio' }}</title>
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="bg-stone-100" x-data="{ nav: false }">
    <aside class="fixed inset-y-0 left-0 z-40 flex w-64 -translate-x-full flex-col bg-ink px-4 py-6 transition lg:translate-x-0" :class="nav && 'translate-x-0'">
        <a href="{{ route('home') }}" class="flex items-center gap-2.5 px-2">
            <span class="grid size-9 place-items-center rounded-full bg-brand-600 font-display text-lg font-bold text-white">H</span>
            <span>
                <span class="block font-display text-lg leading-tight font-semibold text-white">Hearth &amp; Hand</span>
                <span class="block text-xs text-stone-500">{{ $user->isAdmin() ? 'Platform admin' : ($user->seller?->store_name ?? 'Maker studio') }}</span>
            </span>
        </a>

        <nav class="mt-10 space-y-1">
            @foreach ($nav as [$route, $label, $icon, $pattern])
                <a href="{{ route($route) }}" class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"><x-icon :name="$icon" /> {{ $label }}</a>
            @endforeach
        </nav>

        <div class="mt-auto space-y-1 border-t border-white/10 pt-4">
            <a href="{{ route('home') }}" class="nav-link"><x-icon name="home" /> View storefront</a>
            <form method="POST" action="{{ route('logout') }}">@csrf
                <button class="nav-link w-full"><x-icon name="logout" /> Log out</button>
            </form>
            <div class="mt-3 flex items-center gap-3 rounded-xl bg-white/5 px-3 py-2.5">
                <span class="grid size-8 place-items-center rounded-full bg-brand-600 text-xs font-semibold text-white">{{ str($user->name)->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
                <span class="min-w-0 text-xs">
                    <span class="block truncate font-medium text-white">{{ $user->name }}</span>
                    <span class="block truncate text-stone-500">{{ $user->email }}</span>
                </span>
            </div>
        </div>
    </aside>
    <div x-cloak x-show="nav" @click="nav = false" class="fixed inset-0 z-30 bg-black/40 lg:hidden"></div>

    <div class="lg:pl-64">
        <header class="sticky top-0 z-20 border-b border-stone-200 bg-white/85 backdrop-blur">
            <div class="flex items-center gap-4 px-4 py-4 sm:px-8">
                <button class="lg:hidden" @click="nav = true" aria-label="Open navigation"><x-icon name="menu" class="size-6" /></button>
                <div class="min-w-0">
                    <h1 class="truncate font-display text-2xl font-semibold tracking-tight">{{ $title }}</h1>
                    @if ($subtitle)<p class="truncate text-sm text-stone-500">{{ $subtitle }}</p>@endif
                </div>
                <div class="ml-auto flex items-center gap-3">
                    {{ $actions ?? '' }}
                    <span class="badge hidden bg-violet-50 text-violet-700 ring-1 ring-violet-600/20 ring-inset sm:inline-flex">
                        <span class="size-1.5 rounded-full bg-violet-500"></span> Stripe test mode
                    </span>
                </div>
            </div>
        </header>

        <main class="px-4 py-8 sm:px-8">
            <x-flash />
            {{ $slot }}
        </main>
    </div>
</body>
</html>
