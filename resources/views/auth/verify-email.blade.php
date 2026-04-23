<x-guest-layout>
    <div class="mb-8">
        <h1 class="font-display text-3xl font-bold text-stone-900">Check your inbox</h1>
        <p class="text-stone-600 mt-2">We sent a verification link to your email address. Click it to activate your account.</p>
    </div>

    @if (session('status') == 'verification-link-sent')
        <div class="mb-5 rounded-lg bg-emerald-50 text-emerald-800 px-4 py-3 text-sm ring-1 ring-emerald-200">
            A new verification link has been sent.
        </div>
    @endif

    <div class="space-y-3">
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="w-full h-11 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm">
                Resend verification email
            </button>
        </form>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="w-full h-11 text-sm font-medium text-stone-600 hover:text-stone-900">
                Sign out
            </button>
        </form>
    </div>
</x-guest-layout>
