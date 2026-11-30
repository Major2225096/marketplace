@props(['title' => null, 'description' => null])
<!DOCTYPE html>
<html lang="en-GB" data-currency="{{ strtoupper(config('marketplace.currency')) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · ' : '' }}Hearth &amp; Hand: independent British makers</title>
    <meta name="description" content="{{ $description ?? 'Hand-made ceramics, coffee, textiles and more from independent UK makers. One basket, one checkout. Every maker paid directly.' }}">
    <link rel="icon" href="{{ asset('favicon.svg') }}" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('head')
</head>
<body class="flex min-h-screen flex-col">
    <div class="bg-ink text-center text-xs text-stone-300">
        <p class="mx-auto max-w-7xl px-4 py-2">
            Free UK delivery over £50 · Every maker is paid directly through
            <span class="font-semibold text-white">Stripe Connect</span>
        </p>
    </div>

    <header class="sticky top-0 z-30 border-b border-stone-200/80 bg-stone-50/90 backdrop-blur" x-data="{ menu: false, account: false }">
        <div class="mx-auto flex max-w-7xl items-center gap-6 px-4 py-4 sm:px-6">
            <a href="{{ route('home') }}" class="flex items-center gap-2.5">
                <span class="grid size-9 place-items-center rounded-full bg-brand-600 font-display text-lg font-bold text-white">H</span>
                <span class="font-display text-xl font-semibold tracking-tight">Hearth <span class="text-brand-600">&amp;</span> Hand</span>
            </a>

            <nav class="hidden items-center gap-6 text-sm font-medium text-stone-600 lg:flex">
                <a href="{{ route('shop.index') }}" class="hover:text-ink {{ request()->routeIs('shop.*') ? 'text-ink' : '' }}">Shop all</a>
                <a href="{{ route('makers.index') }}" class="hover:text-ink {{ request()->routeIs('makers.*') ? 'text-ink' : '' }}">Our makers</a>
                <a href="{{ route('about') }}" class="hover:text-ink {{ request()->routeIs('about') ? 'text-ink' : '' }}">How it works</a>
            </nav>

            <form action="{{ route('shop.index') }}" class="relative ml-auto hidden w-72 md:block">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-stone-400" />
                <input name="q" value="{{ request('q') }}" placeholder="Search mugs, honey, linen…" class="input rounded-full pl-10">
            </form>

            <div class="ml-auto flex items-center gap-2 md:ml-0">
                <a href="{{ route('cart.index') }}" class="relative grid size-10 place-items-center rounded-full hover:bg-stone-200/60" aria-label="Basket">
                    <x-icon name="shopping-bag" class="size-6" />
                    @if ($cartCount)
                        <span class="absolute -top-0.5 -right-0.5 grid size-5 place-items-center rounded-full bg-brand-600 text-[10px] font-bold text-white">{{ $cartCount }}</span>
                    @endif
                </a>

                @auth
                    <div class="relative">
                        <button @click="account = !account" @click.outside="account = false" class="flex items-center gap-2 rounded-full py-1 pr-2 pl-1 hover:bg-stone-200/60">
                            <span class="grid size-8 place-items-center rounded-full bg-stone-800 text-xs font-semibold text-white">{{ str(auth()->user()->name)->explode(' ')->map(fn ($p) => mb_substr($p, 0, 1))->take(2)->implode('') }}</span>
                            <x-icon name="chevron-down" class="size-4 text-stone-500" />
                        </button>
                        <div x-cloak x-show="account" x-transition.origin.top.right class="absolute right-0 mt-2 w-60 overflow-hidden rounded-2xl border border-stone-200 bg-white py-2 text-sm shadow-xl">
                            <div class="border-b border-stone-100 px-4 pb-2">
                                <p class="font-medium">{{ auth()->user()->name }}</p>
                                <p class="truncate text-xs text-stone-500">{{ auth()->user()->email }}</p>
                            </div>
                            @if (auth()->user()->isAdmin())
                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-stone-50"><x-icon name="chart" class="size-4" /> Admin console</a>
                            @endif
                            @if (auth()->user()->isSeller())
                                <a href="{{ route('seller.dashboard') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-stone-50"><x-icon name="store" class="size-4" /> Maker studio</a>
                            @endif
                            <a href="{{ route('orders.index') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-stone-50"><x-icon name="cube" class="size-4" /> My orders</a>
                            <form method="POST" action="{{ route('logout') }}">@csrf
                                <button class="flex w-full items-center gap-2 px-4 py-2 text-left hover:bg-stone-50"><x-icon name="logout" class="size-4" /> Log out</button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="hidden text-sm font-medium text-stone-600 hover:text-ink sm:block">Log in</a>
                    <a href="{{ route('register') }}" class="btn btn-sm hidden sm:inline-flex">Join</a>
                @endauth

                <button class="grid size-10 place-items-center rounded-full hover:bg-stone-200/60 lg:hidden" @click="menu = !menu" aria-label="Menu">
                    <x-icon name="menu" class="size-6" />
                </button>
            </div>
        </div>
        <nav x-cloak x-show="menu" class="border-t border-stone-200 px-4 py-3 text-sm font-medium lg:hidden">
            <form action="{{ route('shop.index') }}" class="mb-3"><input name="q" placeholder="Search…" class="input rounded-full"></form>
            <a href="{{ route('shop.index') }}" class="block py-2">Shop all</a>
            <a href="{{ route('makers.index') }}" class="block py-2">Our makers</a>
            <a href="{{ route('about') }}" class="block py-2">How it works</a>
            @guest <a href="{{ route('login') }}" class="block py-2">Log in</a> @endguest
        </nav>
    </header>

    <main class="flex-1">
        @if (session('status') || $errors->any())
            <div class="mx-auto max-w-7xl px-4 pt-6 sm:px-6"><x-flash /></div>
        @endif
        {{ $slot }}
    </main>

    <footer class="mt-24 bg-ink text-stone-400">
        <div class="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4">
            <div class="md:col-span-2">
                <p class="font-display text-2xl font-semibold text-white">Hearth &amp; Hand</p>
                <p class="mt-3 max-w-sm text-sm leading-relaxed">A curated marketplace for independent British makers. You check out once; each maker is paid their share directly through Stripe Connect.</p>
                <div class="mt-6 flex flex-wrap gap-3 text-xs">
                    <span class="badge bg-white/10 text-stone-300"><x-icon name="shield-check" class="size-3.5" /> Secure payments by Stripe</span>
                    <span class="badge bg-white/10 text-stone-300"><x-icon name="refund" class="size-3.5" /> 30-day returns</span>
                    <span class="badge bg-white/10 text-stone-300"><x-icon name="truck" class="size-3.5" /> Tracked UK delivery</span>
                </div>
            </div>
            <div>
                <p class="text-sm font-semibold text-white">Shop</p>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach (\App\Models\Category::orderBy('name')->limit(6)->get() as $cat)
                        <li><a href="{{ route('shop.index', ['category' => $cat->slug]) }}" class="hover:text-white">{{ $cat->name }}</a></li>
                    @endforeach
                </ul>
            </div>
            <div>
                <p class="text-sm font-semibold text-white">Marketplace</p>
                <ul class="mt-3 space-y-2 text-sm">
                    <li><a href="{{ route('makers.index') }}" class="hover:text-white">Our makers</a></li>
                    <li><a href="{{ route('about') }}" class="hover:text-white">How payments work</a></li>
                    <li><a href="{{ route('register') }}" class="hover:text-white">Sell with us</a></li>
                    <li><a href="{{ route('credits') }}" class="hover:text-white">Photo credits</a></li>
                </ul>
            </div>
        </div>
        <div class="border-t border-white/10">
            <p class="mx-auto max-w-7xl px-4 py-5 text-xs sm:px-6">© {{ date('Y') }} Hearth &amp; Hand. A demonstration marketplace: makers, products and orders are fictional; payments run in Stripe test mode.</p>
        </div>
    </footer>
</body>
</html>
