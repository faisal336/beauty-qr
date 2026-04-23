<x-guest-layout>
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-stone-900">Choose a new password</h1>
        <p class="text-stone-600 mt-2">Set a new password for your account.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $request->route('token') }}">

        <div>
            <label for="email" class="block text-sm font-medium text-stone-700 mb-1.5">Email</label>
            <input id="email" type="email" name="email" value="{{ old('email', $request->email) }}" required autofocus autocomplete="username"
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('email')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password" class="block text-sm font-medium text-stone-700 mb-1.5">New password</label>
            <input id="password" type="password" name="password" required autocomplete="new-password"
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('password')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-stone-700 mb-1.5">Confirm password</label>
            <input id="password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                   class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" />
            @error('password_confirmation')<p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="w-full h-11 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm">
            Reset password
        </button>
    </form>
</x-guest-layout>
