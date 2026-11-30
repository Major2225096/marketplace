<x-layouts.store title="Create an account">
    <div class="mx-auto max-w-lg px-4 py-14 sm:px-6" x-data="{ role: '{{ old('role', 'customer') }}' }">
        <div class="card p-8 sm:p-10">
            <h1 class="font-display text-3xl font-semibold">Create an account</h1>
            <p class="mt-1 text-stone-500">Shop from independent makers, or open your own studio.</p>

            <form method="POST" action="{{ route('register') }}" class="mt-8 space-y-5">
                @csrf
                <div class="grid grid-cols-2 gap-3">
                    @foreach (['customer' => ['shopping-bag', 'I want to shop'], 'seller' => ['store', 'I\'m a maker']] as $value => [$icon, $label])
                        <label class="flex cursor-pointer flex-col items-center gap-2 rounded-2xl border-2 p-4 text-center text-sm font-medium transition"
                               :class="role === '{{ $value }}' ? 'border-brand-600 bg-brand-50 text-brand-800' : 'border-stone-200 hover:border-stone-300'">
                            <input type="radio" name="role" value="{{ $value }}" x-model="role" class="sr-only">
                            <x-icon :name="$icon" class="size-6" /> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div x-show="role === 'seller'" x-cloak>
                    <label class="label" for="store_name">Studio name</label>
                    <input class="input" id="store_name" name="store_name" value="{{ old('store_name') }}" placeholder="e.g. Harbour Glassworks">
                </div>
                <div>
                    <label class="label" for="name">Your name</label>
                    <input class="input" id="name" name="name" value="{{ old('name') }}" required autocomplete="name">
                </div>
                <div>
                    <label class="label" for="email">Email</label>
                    <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autocomplete="email">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="label" for="password">Password</label>
                        <input class="input" id="password" type="password" name="password" required autocomplete="new-password">
                    </div>
                    <div>
                        <label class="label" for="password_confirmation">Confirm</label>
                        <input class="input" id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password">
                    </div>
                </div>
                <button class="btn-brand w-full py-3">Create account</button>
            </form>
            <p class="mt-6 text-center text-sm text-stone-500">Already have an account? <a href="{{ route('login') }}" class="link">Log in</a></p>
        </div>
    </div>
</x-layouts.store>
