<x-guest-layout>
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-stone-900">Forgot your password?</h1>
        <p class="text-stone-600 mt-2">Enter your email and we'll send you a reset link.</p>
    </div>

    <x-auth-session-status class="mb-4 text-sm text-emerald-600" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-5">
        @csrf

        <div>
            <label for="email" class="block text-sm font-medium text-stone-700 mb-1.5">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}" required autofocus
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('email')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full h-11 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm">
            Send reset link
        </button>

        <p class="text-sm text-stone-600 text-center">
            <a href="{{ route('login') }}" class="text-brand-700 hover:text-brand-800 font-semibold">Back to sign in</a>
        </p>
    </form>
</x-guest-layout>
