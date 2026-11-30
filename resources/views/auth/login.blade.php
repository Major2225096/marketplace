<x-layouts.app title="Log in">
    <div class="mx-auto max-w-md card">
        <h1 class="mb-6 text-xl font-semibold">Log in</h1>
        <form method="POST" action="{{ route('login') }}" class="space-y-4">
            @csrf
            <div>
                <label class="label" for="email">Email</label>
                <input class="input" id="email" type="email" name="email" value="{{ old('email') }}" required autofocus>
            </div>
            <div>
                <label class="label" for="password">Password</label>
                <input class="input" id="password" type="password" name="password" required>
            </div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember"> Remember me</label>
            <button class="btn w-full">Log in</button>
        </form>
        <p class="mt-6 text-xs text-slate-500">Demo accounts (password <code>password</code>): admin@example.com, customer@example.com, seller1@example.com, seller2@example.com, seller3@example.com</p>
    </div>
</x-layouts.app>
