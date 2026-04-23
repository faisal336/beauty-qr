<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $restaurant->name }} — Menu</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-50 text-stone-900 antialiased font-sans min-h-full">

<main class="max-w-2xl mx-auto px-4 pb-32 pt-6">
    {{-- Hero --}}
    <header class="relative rounded-3xl overflow-hidden bg-gradient-to-br from-stone-900 via-stone-800 to-brand-900 text-white p-8">
        <div class="absolute inset-0 opacity-40" style="background-image:radial-gradient(circle at 20% 30%, rgba(251,191,36,.6), transparent 45%), radial-gradient(circle at 80% 80%, rgba(220,38,38,.4), transparent 45%);"></div>
        <div class="relative">
            <div class="flex items-center gap-4">
                <div class="h-14 w-14 rounded-xl bg-white/95 grid place-items-center text-brand-700 font-display font-bold text-xl shadow-lg">
                    {{ \Illuminate\Support\Str::of($restaurant->name)->split('/\s+/')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                </div>
                <div>
                    <h1 class="font-display text-2xl font-bold leading-tight">{{ $restaurant->name }}</h1>
                    @if($restaurant->city)
                        <div class="text-sm text-white/80 mt-0.5">{{ $restaurant->city }}</div>
                    @endif
                </div>
            </div>
            @if($restaurant->description)
                <p class="text-white/90 mt-4 max-w-lg leading-relaxed">{{ $restaurant->description }}</p>
            @endif
        </div>
    </header>

    <section class="mt-10 text-center py-16">
        <div class="mx-auto h-14 w-14 rounded-xl bg-brand-100 text-brand-700 grid place-items-center mb-4">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14z"/><path d="M8 7h8M8 11h6"/></svg>
        </div>
        <h2 class="font-display text-xl font-bold">Menu is on its way</h2>
        <p class="text-stone-600 mt-2 max-w-sm mx-auto">This restaurant is setting up their menu. Check back soon.</p>
    </section>
</main>

{{-- Floating CTAs --}}
@if($restaurant->whatsapp || $restaurant->phone)
    <div class="fixed bottom-0 inset-x-0 px-4 pb-5 pt-8 bg-gradient-to-t from-stone-50 via-stone-50/95 to-transparent">
        <div class="max-w-2xl mx-auto flex items-center gap-2">
            @if($restaurant->phone)
                <a href="tel:{{ $restaurant->phone }}" class="h-12 w-12 rounded-full bg-white ring-1 ring-stone-200 grid place-items-center shadow-sm">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#1c1917" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.88.33 1.74.63 2.56a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.52-1.21a2 2 0 0 1 2.11-.45c.82.3 1.68.51 2.56.63A2 2 0 0 1 22 16.92z"/></svg>
                </a>
            @endif
            @if($restaurant->whatsapp)
                <a href="https://wa.me/{{ preg_replace('/\D/', '', $restaurant->whatsapp) }}?text={{ urlencode("Hi, I'd like to order from {$restaurant->name}") }}"
                   class="flex-1 h-12 rounded-full bg-[#128C7E] hover:bg-[#075E54] text-white font-semibold flex items-center justify-center gap-2 shadow-lg">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2zm5.75 14.14c-.24.68-1.4 1.3-1.93 1.34-.49.05-1.1.2-3.73-.79-3.13-1.18-5.13-4.41-5.29-4.62-.16-.21-1.27-1.68-1.27-3.2 0-1.52.8-2.27 1.08-2.58.28-.31.61-.38.82-.38h.59c.19 0 .44-.07.69.52.24.58.83 2.01.9 2.16.07.15.12.33.02.52-.1.19-.15.31-.29.48-.14.16-.3.37-.43.49-.14.14-.29.29-.12.56.16.28.72 1.2 1.56 1.94 1.07.95 1.98 1.24 2.27 1.38.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.28.38-.23.64-.14.26.09 1.66.78 1.94.92.28.14.47.21.54.33.07.12.07.71-.17 1.39z"/></svg>
                    Order on WhatsApp
                </a>
            @endif
        </div>
    </div>
@endif

</body>
</html>
