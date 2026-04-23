<x-guest-layout>
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-stone-900">Welcome back</h1>
        <p class="text-stone-600 mt-2">Sign in to manage your menu and QR codes.</p>
    </div>

    <x-auth-session-status class="mb-4 text-sm text-emerald-600" :status="session('status')" />

    <form method="POST" action="{{ route('login') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-stone-700 mb-1.5">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('email')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700 mb-1.5">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div class="flex items-center justify-between">
            <label for="remember_me" class="inline-flex items-center">
                <input id="remember_me" type="checkbox" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500" name="remember">
                <span class="ms-2 text-sm text-stone-600">Remember me</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm text-brand-700 hover:text-brand-800 font-medium" href="{{ route('password.request') }}">
                    Forgot password?
                </a>
            @endif
        </div>

        <button type="submit" class="w-full h-11 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm">
            Sign in
        </button>

        <p class="text-sm text-stone-600 text-center">
            New here? <a href="{{ route('register') }}" class="text-brand-700 hover:text-brand-800 font-semibold">Create an account</a>
        </p>
    </form>
</x-guest-layout>
