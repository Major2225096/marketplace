<x-layouts.app title="Register">
    <div class="mx-auto max-w-md card">
        <h1 class="mb-6 text-xl font-semibold">Create an account</h1>
        <form method="POST" action="{{ route('register') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="name">Name</label>
                <input class="input" id="name" name="name" value="{{ old('name') }}" required>
            </div>
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required>
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="label" for="password">Password</label>
                    <input class="input" id="password" type="password" name="password" required>
                </div>
                <div>
                    <label class="label" for="password_confirmation">Confirm</label>
                    <input class="input" id="password_confirmation" type="password" name="password_confirmation" required>
                </div>
            </div>
            <fieldset>
                <legend class="label">I want to</legend>
                <label class="mr-4 text-sm"><input type="radio" name="role" value="customer" @checked(old('role', 'customer') === 'customer')> Buy</label>
                <label class="text-sm"><input type="radio" name="role" value="seller" @checked(old('role') === 'seller')> Sell</label>
            </fieldset>
            <div>
                <label class="label" for="store_name">Store name (sellers only)</label>
                <input class="input" id="store_name" name="store_name" value="{{ old('store_name') }}">
            </div>
            <button class="btn w-full">Register</button>
        </form>
    </div>
</x-layouts.app>
