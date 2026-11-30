<x-layouts.store title="Log in">
    <div class="mx-auto grid max-w-6xl gap-10 px-4 py-14 sm:px-6 lg:grid-cols-2">
        <div class="card p-8 sm:p-10">
            <h1 class="font-display text-3xl font-semibold">Welcome back</h1>
            <p class="mt-1 text-stone-500">Log in to your account.</p>
            <form method="POST" action="{{ route('login') }}" class="mt-8 space-y-5">
                @csrf
                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email">
                </div>
                <div>
                    <label class="label" for="password">Password</label>
                    <input class="input" id="password" type="password" name="password" required autocomplete="current-password">
                </div>
                <label class="flex items-center gap-2 text-sm text-stone-600"><input type="checkbox" name="remember" class="rounded border-stone-300"> Remember me</label>
                <button class="btn w-full py-3">Log in</button>
            </form>
            <p class="mt-6 text-center text-sm text-stone-500">New here? <a href="{{ route('register') }}" class="link">Create an account</a></p>
        </div>

        <div class="rounded-3xl bg-ink p-8 text-white sm:p-10">
            <p class="eyebrow text-brand-300">Demo accounts</p>
            <h2 class="mt-2 font-display text-2xl font-semibold">Explore every side of the marketplace</h2>
            <p class="mt-2 text-sm text-stone-400">Click an account to fill in its email. The password is set by whoever deployed this demo.</p>
            <div class="mt-6 space-y-3" x-data>
                @foreach ([
                    ['admin@example.com', 'Platform admin', 'Revenue dashboard, every order, refunds before and after payout, the ledger', 'chart'],
                    ['seller1@example.com', 'Maker: Northwind Ceramics', 'Sales, payouts, orders to dispatch, Stripe onboarding', 'store'],
                    ['seller2@example.com', 'Maker: Copperleaf Coffee', 'A second maker with its own split and payouts', 'store'],
                    ['customer@example.com', 'Customer: Casey Morgan', 'Order history with partial refunds', 'user'],
                ] as [$email, $role, $desc, $icon])
                    <button type="button" @click="document.getElementById('email').value='{{ $email }}'; document.getElementById('password').focus()"
                            class="flex w-full items-start gap-4 rounded-2xl bg-white/5 p-4 text-left ring-1 ring-white/10 transition hover:bg-white/10">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-brand-600/20 text-brand-300"><x-icon :name="$icon" /></span>
                        <span>
                            <span class="block font-semibold">{{ $role }}</span>
                            <span class="block text-xs text-stone-400">{{ $email }}</span>
                            <span class="mt-1 block text-sm text-stone-300">{{ $desc }}</span>
                        </span>
                    </button>
                @endforeach
            </div>
        </div>
    </div>
</x-layouts.store>
