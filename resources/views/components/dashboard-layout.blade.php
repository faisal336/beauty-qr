@props([
    'title' => 'Dashboard',
    'eyebrow' => 'Dashboard',
    'nav' => 'overview',
])

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="h-full bg-stone-100 text-stone-900 antialiased font-sans">

<div class="flex min-h-screen">

    {{-- Sidebar --}}
    <aside class="w-64 bg-stone-950 text-stone-300 flex flex-col shrink-0">
        <a href="{{ route('dashboard') }}" class="p-5 flex items-center gap-3 border-b border-white/5 hover:bg-white/5">
            <div class="h-9 w-9 rounded-lg bg-gradient-to-br from-brand-500 to-brand-700 grid place-items-center text-white">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
            </div>
            <div>
                <div class="text-sm font-semibold text-white">{{ config('app.name') }}</div>
                <div class="text-[11px] text-stone-500">Builder</div>
            </div>
        </a>

        <div class="px-3 py-4 text-[11px] uppercase tracking-widest text-stone-500">Workspace</div>

        <nav class="px-3 space-y-1 text-sm">
            @php
                $items = [
                    ['key' => 'overview',  'route' => 'dashboard',          'label' => 'Overview',           'icon' => 'grid'],
                    ['key' => 'profile',   'route' => 'dashboard.profile',  'label' => 'Restaurant profile','icon' => 'user'],
                    ['key' => 'menu',      'route' => 'dashboard.menu',     'label' => 'Menu builder',       'icon' => 'book'],
                    ['key' => 'qr',        'route' => 'dashboard.qr',       'label' => 'QR codes',           'icon' => 'qr'],
                    ['key' => 'reviews',   'route' => 'dashboard.reviews',  'label' => 'Reviews',            'icon' => 'star'],
                    ['key' => 'analytics', 'route' => 'dashboard.analytics','label' => 'Analytics',          'icon' => 'chart'],
                    ['key' => 'settings',  'route' => 'dashboard.settings', 'label' => 'Settings',           'icon' => 'cog'],
                ];
            @endphp

            @foreach($items as $item)
                @php
                    $href = \Illuminate\Support\Facades\Route::has($item['route']) ? route($item['route']) : '#';
                    $active = $nav === $item['key'];
                @endphp
                <a href="{{ $href }}"
                   @class([
                        'flex items-center gap-3 px-3 py-2 rounded-lg',
                        'bg-brand-500/10 text-brand-300 font-medium' => $active,
                        'hover:bg-white/5' => ! $active,
                   ])>
                    <x-dashboard-icon name="{{ $item['icon'] }}" />
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="mt-auto p-3">
            @auth
                @if (auth()->user()->restaurant?->trial_ends_at && auth()->user()->restaurant->trial_ends_at->isFuture())
                    <div class="rounded-xl p-4 bg-gradient-to-br from-brand-500/10 to-brand-700/10 ring-1 ring-brand-500/20 mb-3">
                        <div class="flex items-center gap-2 text-brand-300 text-xs font-semibold">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/></svg>
                            Trial · {{ (int) now()->diffInDays(auth()->user()->restaurant->trial_ends_at, false) }} days left
                        </div>
                        <div class="text-sm text-white mt-2 font-medium leading-snug">Upgrade to Pro for unlimited items.</div>
                        <a href="#" class="mt-3 block text-center w-full bg-brand-500 hover:bg-brand-400 text-stone-950 text-sm font-semibold py-1.5 rounded-lg">Upgrade</a>
                    </div>
                @endif

                <form method="POST" action="{{ route('logout') }}" class="contents">
                    @csrf
                    <div class="flex items-center gap-3 p-2 rounded-lg hover:bg-white/5">
                        <div class="h-8 w-8 rounded-full bg-gradient-to-br from-brand-300 to-brand-600 grid place-items-center text-stone-950 font-semibold text-xs">
                            {{ \Illuminate\Support\Str::of(auth()->user()->name)->split('/\s+/')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="text-sm text-white truncate">{{ auth()->user()->name }}</div>
                            <div class="text-[11px] text-stone-500 truncate">{{ auth()->user()->restaurant?->name ?? auth()->user()->email }}</div>
                        </div>
                        <button type="submit" class="text-stone-500 hover:text-white" title="Sign out">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>
                        </button>
                    </div>
                </form>
            @endauth
        </div>
    </aside>

    {{-- Main --}}
    <div class="flex-1 flex flex-col min-w-0">
        <header class="h-16 bg-white border-b border-stone-200 flex items-center px-8 gap-4">
            <div class="min-w-0">
                <div class="text-[11px] text-stone-500">{{ $eyebrow }}</div>
                <div class="font-display text-lg font-semibold truncate">{{ $title }}</div>
            </div>
            <div class="ml-auto flex items-center gap-2">
                {{ $actions ?? '' }}
                @auth
                    @if(auth()->user()->restaurant)
                        <a href="{{ route('menu.show', auth()->user()->restaurant->slug) }}" target="_blank"
                           class="h-10 px-4 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold flex items-center gap-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 3h6v6M10 14 21 3M21 14v7H3V3h7"/></svg>
                            Preview menu
                        </a>
                    @endif
                @endauth
            </div>
        </header>

        <main class="flex-1 overflow-auto">
            {{ $slot }}
        </main>
    </div>
</div>

@livewireScripts
</body>
</html>
