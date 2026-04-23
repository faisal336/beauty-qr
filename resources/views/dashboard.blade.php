<x-dashboard-layout title="Overview" eyebrow="Dashboard" nav="overview">
    @php
        $user = auth()->user();
        $restaurant = $user->restaurant;
    @endphp

    <div class="max-w-7xl mx-auto p-8">

        {{-- Greeting --}}
        <div class="flex items-end justify-between mb-8">
            <div>
                <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">
                    {{ now()->format('l, F j') }}
                </div>
                <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">
                    Welcome back, {{ \Illuminate\Support\Str::of($user->name)->before(' ') }}.
                </h1>
                <p class="text-stone-600 mt-1">
                    @if($restaurant)
                        Here's what's happening at <span class="font-medium text-stone-900">{{ $restaurant->name }}</span>.
                    @else
                        Let's get your restaurant set up.
                    @endif
                </p>
            </div>
        </div>

        @unless($restaurant)
            <div class="bg-gradient-to-br from-brand-500 to-brand-700 text-white rounded-2xl p-8 shadow-pop">
                <div class="max-w-2xl">
                    <div class="text-xs font-semibold tracking-widest uppercase text-brand-100">Get started</div>
                    <h2 class="font-display text-2xl font-bold mt-1">Create your restaurant profile</h2>
                    <p class="mt-2 text-brand-50">You're one step away from your first QR menu. Add your restaurant's name, logo and contact details.</p>
                    <a href="{{ route('dashboard.profile') }}" class="mt-5 inline-flex items-center gap-2 bg-white text-brand-700 font-semibold px-5 h-11 rounded-lg hover:bg-brand-50">
                        Create profile
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
                <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
                    <div class="text-xs font-medium text-stone-500">Menu items</div>
                    <div class="mt-3 font-display text-3xl font-bold">{{ $restaurant->menuItems()->count() }}</div>
                    <div class="mt-1 text-xs text-stone-500">across {{ $restaurant->categories()->count() }} categories</div>
                </div>
                <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
                    <div class="text-xs font-medium text-stone-500">Scans · 7 days</div>
                    <div class="mt-3 font-display text-3xl font-bold">{{ $restaurant->scans()->where('scanned_at', '>=', now()->subDays(7))->count() }}</div>
                    <div class="mt-1 text-xs text-stone-500">last 7 days</div>
                </div>
                <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
                    <div class="text-xs font-medium text-stone-500">Active QR codes</div>
                    <div class="mt-3 font-display text-3xl font-bold">{{ $restaurant->qrCodes()->where('is_active', true)->count() }}</div>
                    <div class="mt-1 text-xs text-stone-500">currently live</div>
                </div>
                <div class="bg-gradient-to-br from-stone-900 to-stone-800 text-white rounded-2xl p-5 ring-1 ring-stone-900 shadow-card">
                    <div class="flex items-center justify-between">
                        <div class="text-xs font-medium text-stone-400">Plan</div>
                        @if($restaurant->trial_ends_at?->isFuture())
                            <span class="text-[10px] font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 px-2 py-0.5 rounded-full">Trial</span>
                        @endif
                    </div>
                    <div class="mt-3 font-display text-3xl font-bold capitalize">{{ $restaurant->plan_type }}</div>
                    <div class="mt-1 text-xs text-stone-400">
                        @if($restaurant->trial_ends_at?->isFuture())
                            {{ (int) now()->diffInDays($restaurant->trial_ends_at, false) }} days left · <a href="#" class="text-brand-400 font-semibold">Upgrade</a>
                        @else
                            Active subscription
                        @endif
                    </div>
                </div>
            </div>

            <div class="grid md:grid-cols-3 gap-4">
                <a href="{{ route('dashboard.menu') }}" class="group bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                    <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14z"/><path d="M8 7h8M8 11h6"/></svg>
                    </div>
                    <div class="font-display font-semibold">Add menu items</div>
                    <p class="text-sm text-stone-600 mt-1">Build out categories and items with photos and prices.</p>
                </a>
                <a href="{{ route('dashboard.qr') }}" class="group bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                    <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                    </div>
                    <div class="font-display font-semibold">Generate QR codes</div>
                    <p class="text-sm text-stone-600 mt-1">Create per-table QR codes and print-ready PDF cards.</p>
                </a>
                <a href="{{ route('menu.show', $restaurant->slug) }}" target="_blank" class="group bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                    <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    </div>
                    <div class="font-display font-semibold">Preview public menu</div>
                    <p class="text-sm text-stone-600 mt-1">See what your customers will see when they scan.</p>
                </a>
            </div>
        @endunless
    </div>
</x-dashboard-layout>
