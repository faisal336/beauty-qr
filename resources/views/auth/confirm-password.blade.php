<x-guest-layout>
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-stone-900">Confirm your password</h1>
        <p class="text-stone-600 mt-2">This is a secure area. Please confirm your password to continue.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-5">
        @csrf

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700 mb-1.5">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password" autofocus
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full h-11 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm">
            Confirm
        </button>
    </form>
</x-guest-layout>
