<x-layouts.store title="How it works">
    <section class="border-b border-stone-200 bg-white">
        <div class="mx-auto max-w-4xl px-4 py-16 text-center sm:px-6">
            <p class="eyebrow">How payments work</p>
            <h1 class="mt-3 font-display text-4xl font-semibold sm:text-5xl">One checkout. Every maker paid fairly.</h1>
            <p class="mt-5 text-lg text-stone-600">Hearth &amp; Hand runs on Stripe Connect. Here's exactly what happens to your money, including when something needs to be refunded.</p>
        </div>
    </section>

    <div class="mx-auto max-w-5xl px-4 py-16 sm:px-6">
        {{-- Worked example --}}
        <div class="card p-8">
            <p class="eyebrow">Worked example</p>
            <h2 class="mt-2 font-display text-2xl font-semibold">A £130.50 basket from two makers</h2>
            <div class="mt-8 grid items-center gap-4 md:grid-cols-[1fr_auto_1fr_auto_1.4fr]">
                <div class="rounded-2xl bg-stone-50 p-5 text-center ring-1 ring-stone-200">
                    <x-icon name="card" class="mx-auto size-7 text-stone-500" />
                    <p class="mt-2 text-sm text-stone-500">Customer pays once</p>
                    <p class="font-display text-2xl font-semibold">£130.50</p>
                </div>
                <x-icon name="arrow-right" class="mx-auto size-6 rotate-90 text-stone-400 md:rotate-0" />
                <div class="rounded-2xl bg-ink p-5 text-center text-white">
                    <x-icon name="shield-check" class="mx-auto size-7 text-brand-300" />
                    <p class="mt-2 text-sm text-stone-400">Held by the platform</p>
                    <p class="font-display text-2xl font-semibold">Stripe</p>
                </div>
                <x-icon name="arrow-right" class="mx-auto size-6 rotate-90 text-stone-400 md:rotate-0" />
                <div class="space-y-3">
                    <div class="rounded-2xl bg-brand-50 p-4 ring-1 ring-brand-100">
                        <p class="text-sm font-semibold">Northwind Ceramics: £81.00</p>
                        <p class="text-xs text-stone-600">£72.90 to the maker · £8.10 commission (10%)</p>
                    </div>
                    <div class="rounded-2xl bg-brand-50 p-4 ring-1 ring-brand-100">
                        <p class="text-sm font-semibold">Copperleaf Coffee: £49.50</p>
                        <p class="text-xs text-stone-600">£43.56 to the maker · £5.94 commission (12%)</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-3">
            @foreach ([
                ['card', 'Single payment', 'Your whole basket is one Stripe payment, tagged so it can be traced to every maker it pays.'],
                ['clock', 'Held during dispatch', 'Each maker\'s share stays with us until they mark the order dispatched, plus a 7-day window for problems.'],
                ['banknotes', 'Transferred to the maker', 'Then a Stripe transfer sends the maker\'s net share to their own connected account.'],
            ] as [$icon, $t, $d])
                <div class="card">
                    <span class="grid size-11 place-items-center rounded-xl bg-brand-50 text-brand-700"><x-icon :name="$icon" class="size-6" /></span>
                    <h3 class="mt-4 font-semibold">{{ $t }}</h3>
                    <p class="mt-1 text-sm leading-relaxed text-stone-600">{{ $d }}</p>
                </div>
            @endforeach
        </div>

        {{-- Refunds --}}
        <h2 class="mt-20 font-display text-3xl font-semibold">What happens when you're refunded</h2>
        <p class="mt-3 text-stone-600">Refunds are always paid to you straight away. What changes is how the money is recovered from the maker. That depends on whether they've already been paid.</p>

        <div class="mt-8 grid gap-6 md:grid-cols-2">
            <div class="card border-sky-200">
                <x-status value="before_transfer" />
                <h3 class="mt-3 text-lg font-semibold">Before the maker is paid</h3>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-stone-600">
                    <li>We refund you from the original payment.</li>
                    <li>The maker's upcoming payout is reduced by their share of the refund. Our commission on that part is refunded too.</li>
                    <li>Nothing needs to be clawed back, because the money never left us.</li>
                </ol>
            </div>
            <div class="card border-orange-200">
                <x-status value="after_transfer" />
                <h3 class="mt-3 text-lg font-semibold">After the maker is paid</h3>
                <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-stone-600">
                    <li>We refund you first, so you're never left waiting.</li>
                    <li>We reverse the maker's share of the original Stripe transfer.</li>
                    <li>If their balance can't cover it, the amount is recorded as a balance owed and taken from their next payout.</li>
                </ol>
            </div>
        </div>

        <div class="mt-16 rounded-3xl bg-ink p-8 text-center text-white sm:p-12">
            <h2 class="font-display text-3xl font-semibold">Ready to find something special?</h2>
            <a href="{{ route('shop.index') }}" class="btn-brand mt-6 px-8 py-3">Start shopping</a>
        </div>
    </div>
</x-layouts.store>
