<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-stone-50 text-stone-900 antialiased font-sans">

<div class="min-h-full grid md:grid-cols-2">

    {{-- Left: form --}}
    <div class="flex flex-col px-6 py-10 md:px-12 lg:px-20">
        <a href="{{ route('home') }}" class="flex items-center gap-3">
            <div class="h-10 w-10 rounded-xl bg-gradient-to-br from-brand-500 to-brand-700 grid place-items-center text-white shadow-pop">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
            </div>
            <div>
                <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">QR Menu Builder</div>
                <div class="text-sm text-stone-500">For restaurants in Pakistan</div>
            </div>
        </a>

        <div class="flex-1 flex items-center">
            <div class="w-full max-w-sm mx-auto">
                {{ $slot }}
            </div>
        </div>

        <div class="text-xs text-stone-400">
            © {{ date('Y') }} {{ config('app.name') }}
        </div>
    </div>

    {{-- Right: brand pane --}}
    <div class="hidden md:flex relative bg-gradient-to-br from-stone-900 via-stone-800 to-brand-900 text-white p-12 overflow-hidden">
        <div class="absolute inset-0 opacity-40" style="background-image:radial-gradient(circle at 20% 30%, rgba(251,191,36,.6), transparent 45%), radial-gradient(circle at 80% 80%, rgba(220,38,38,.4), transparent 45%);"></div>
        <div class="relative flex flex-col justify-between h-full w-full">
            <div></div>
            <div class="max-w-lg">
                <div class="text-xs font-semibold tracking-widest uppercase text-brand-300">A better menu for your restaurant</div>
                <h2 class="font-display text-4xl font-bold leading-tight mt-3">
                    Scan. View. Order.
                    <span class="text-brand-300">All from the table.</span>
                </h2>
                <p class="mt-4 text-white/80 leading-relaxed">
                    Build a beautiful digital menu, get a QR code, and let your customers order directly over WhatsApp — no app, no printing.
                </p>
            </div>
            <div class="flex items-center gap-6 text-sm text-white/60">
                <div class="flex items-center gap-2">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" class="text-brand-400"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                    Trusted by Lahore restaurants
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>
