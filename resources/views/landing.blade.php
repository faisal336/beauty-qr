@php
    use App\Models\Plan;
    $plans = Plan::where('is_active', true)->orderBy('sort_order')->get();
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full scroll-smooth">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#1c1917">
<title>{{ config('app.name') }} — Digital menus for Pakistani restaurants</title>
<meta name="description" content="Build a beautiful QR menu for your restaurant in minutes. Digital menu, WhatsApp ordering, printable QR codes — made for Lahore.">
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="h-full bg-stone-50 text-stone-900 antialiased font-sans">

{{-- Top bar --}}
<header class="sticky top-0 z-40 bg-stone-50/90 backdrop-blur border-b border-stone-200">
    <div class="max-w-6xl mx-auto px-6 h-16 flex items-center">
        <a href="/" class="flex items-center gap-3">
            <div class="h-9 w-9 rounded-lg bg-gradient-to-br from-brand-500 to-brand-700 grid place-items-center text-white shadow">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
            </div>
            <div class="font-display font-bold">{{ config('app.name') }}</div>
        </a>
        <nav class="ml-auto flex items-center gap-6 text-sm font-medium">
            <a href="#features" class="hidden sm:block text-stone-600 hover:text-stone-900">Features</a>
            <a href="#pricing" class="hidden sm:block text-stone-600 hover:text-stone-900">Pricing</a>
            <a href="#demo" class="hidden sm:block text-stone-600 hover:text-stone-900">See demo</a>
            <a href="{{ route('login') }}" class="text-stone-600 hover:text-stone-900">Sign in</a>
            <a href="{{ route('register') }}" class="h-10 px-4 rounded-lg bg-stone-900 hover:bg-stone-800 text-white font-semibold flex items-center">Get started</a>
        </nav>
    </div>
</header>

{{-- Hero --}}
<section class="relative overflow-hidden">
    <div class="absolute inset-0 opacity-60 pointer-events-none" style="background-image:radial-gradient(circle at 15% 20%, rgba(251,191,36,.18), transparent 40%), radial-gradient(circle at 85% 80%, rgba(253,230,138,.22), transparent 45%);"></div>

    <div class="relative max-w-6xl mx-auto px-6 pt-16 md:pt-24 pb-16 md:pb-24 grid md:grid-cols-2 gap-12 items-center">
        <div>
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Built for Lahore</div>
            <h1 class="font-display text-4xl md:text-5xl lg:text-6xl font-bold tracking-tight leading-[1.05] mt-3">
                Your menu.
                <br/>
                One <span class="text-brand-600">QR code</span>
                <br/>
                away.
            </h1>
            <p class="text-stone-600 mt-5 text-lg leading-relaxed max-w-md">
                Build a beautiful digital menu, get a printable QR code, and let customers order on WhatsApp — no app, no printing, no waste.
            </p>
            <div class="mt-8 flex flex-wrap items-center gap-3">
                <a href="{{ route('register') }}" class="h-12 px-6 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold flex items-center gap-2 shadow-sm">
                    Start free for 30 days
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </a>
                <a href="#demo" class="h-12 px-6 rounded-lg bg-white ring-1 ring-stone-200 hover:bg-stone-100 font-semibold flex items-center gap-2">
                    See live demo
                </a>
            </div>
            <div class="mt-8 flex items-center gap-5 text-sm text-stone-500">
                <div class="flex items-center gap-1.5">
                    <svg class="text-emerald-600" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    No card required
                </div>
                <div class="flex items-center gap-1.5">
                    <svg class="text-emerald-600" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                    Up in 10 minutes
                </div>
            </div>
        </div>

        {{-- Phone mockup --}}
        <div class="relative">
            <div class="mx-auto w-full max-w-sm rounded-[40px] p-3 bg-gradient-to-b from-stone-900 to-stone-950 shadow-pop">
                <div class="rounded-[28px] overflow-hidden bg-stone-50 aspect-[9/19] relative">
                    <div class="h-32 bg-gradient-to-br from-stone-900 via-stone-800 to-brand-900 p-5 text-white">
                        <div class="flex items-center gap-2 text-xs text-white/70 font-medium">
                            <span>9:41</span>
                            <span class="ml-auto">100%</span>
                        </div>
                        <div class="mt-3 flex items-center gap-2.5">
                            <div class="h-9 w-9 rounded-lg bg-white/95 grid place-items-center text-brand-700 font-display font-bold text-xs">LK</div>
                            <div>
                                <div class="font-display font-bold text-sm">Lahore Karahi House</div>
                                <div class="text-[10px] text-white/80 flex items-center gap-1">
                                    <svg width="9" height="9" viewBox="0 0 24 24" fill="currentColor" class="text-brand-300"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                                    4.7 · Gulberg
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="p-4 space-y-2.5">
                        <div class="flex gap-2 overflow-x-hidden">
                            <span class="px-2.5 py-1 rounded-full bg-stone-900 text-white text-[10px] font-medium">BBQ</span>
                            <span class="px-2.5 py-1 rounded-full bg-white ring-1 ring-stone-200 text-stone-600 text-[10px] font-medium">Karahi</span>
                            <span class="px-2.5 py-1 rounded-full bg-white ring-1 ring-stone-200 text-stone-600 text-[10px] font-medium">Biryani</span>
                        </div>
                        <div class="rounded-xl bg-white ring-1 ring-stone-200 p-2 flex gap-2 items-start">
                            <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-red-700 to-red-900 shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <div class="text-xs font-semibold">Chicken Tikka</div>
                                    <div class="text-xs font-display font-bold">Rs. 950</div>
                                </div>
                                <p class="text-[10px] text-stone-500 mt-0.5 line-clamp-1">Marinated overnight, tandoor cooked.</p>
                            </div>
                        </div>
                        <div class="rounded-xl bg-white ring-1 ring-stone-200 p-2 flex gap-2 items-start">
                            <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-amber-700 to-amber-900 shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <div class="text-xs font-semibold">Seekh Kebab</div>
                                    <div class="text-xs font-display font-bold">Rs. 850</div>
                                </div>
                                <p class="text-[10px] text-stone-500 mt-0.5 line-clamp-1">Char-grilled with fresh herbs.</p>
                            </div>
                        </div>
                        <div class="rounded-xl bg-white ring-1 ring-stone-200 p-2 flex gap-2 items-start">
                            <div class="h-12 w-12 rounded-lg bg-gradient-to-br from-amber-500 to-amber-800 shrink-0"></div>
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between">
                                    <div class="text-xs font-semibold">Chicken Biryani</div>
                                    <div class="text-xs font-display font-bold">Rs. 550</div>
                                </div>
                                <p class="text-[10px] text-stone-500 mt-0.5 line-clamp-1">Long-grain basmati, house masala.</p>
                            </div>
                        </div>
                    </div>
                    <div class="absolute bottom-3 inset-x-3">
                        <div class="h-9 rounded-full bg-[#128C7E] text-white text-xs font-semibold flex items-center justify-center gap-1.5 shadow-lg">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                            Order on WhatsApp
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

{{-- Features --}}
<section id="features" class="bg-white border-y border-stone-200 py-20">
    <div class="max-w-6xl mx-auto px-6">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">What you get</div>
            <h2 class="font-display text-3xl md:text-4xl font-bold tracking-tight mt-2">Everything you need to put your menu online.</h2>
            <p class="text-stone-600 mt-4">Less than an app. More than a PDF. Designed for how Pakistani restaurants actually operate.</p>
        </div>

        <div class="mt-12 grid md:grid-cols-3 gap-6">
            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14z"/><path d="M8 7h8M8 11h6"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">Drag-and-drop menu builder</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">Categories, items, photos and prices. Reorder by dragging. Mark items as unavailable in one tap when you run out.</p>
            </div>

            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">Printable QR codes</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">Generate unique QR codes for every table. Download as print-ready PDF table tents. See which table drives the most scans.</p>
            </div>

            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">WhatsApp ordering</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">Customers tap the order button and land in WhatsApp with your number pre-filled. No delivery-app commissions.</p>
            </div>

            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 3v18h18"/><path d="M7 14l4-4 4 4 5-5"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">Scan analytics</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">See exactly which QRs your customers are scanning. Track trends over 7, 30 or 90 days. Find out what's working.</p>
            </div>

            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">Reviews, built in</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">Customers rate you right from the menu. Approve or hide reviews from your dashboard. Social proof without Google.</p>
            </div>

            <div class="bg-stone-50 rounded-2xl p-6 ring-1 ring-stone-200">
                <div class="h-10 w-10 rounded-lg bg-brand-100 text-brand-700 grid place-items-center mb-4">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v4l3 3"/></svg>
                </div>
                <h3 class="font-display text-lg font-bold">Three menu themes</h3>
                <p class="text-sm text-stone-600 mt-2 leading-relaxed">Pick Classic (serif, elegant), Modern (dark, editorial), or Minimal (clean, white). Changes apply instantly.</p>
            </div>
        </div>
    </div>
</section>

{{-- Demo --}}
<section id="demo" class="py-20">
    <div class="max-w-6xl mx-auto px-6">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Live demos</div>
            <h2 class="font-display text-3xl md:text-4xl font-bold tracking-tight mt-2">See it yourself.</h2>
            <p class="text-stone-600 mt-4">Open any of these menus on your phone. This is exactly what your customers will see.</p>
        </div>

        <div class="mt-12 grid md:grid-cols-3 gap-6">
            <a href="{{ url('/lahore-karahi-house') }}" target="_blank" class="group bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Modern</div>
                <div class="font-display font-bold text-xl mt-1">Lahore Karahi House</div>
                <p class="text-sm text-stone-600 mt-2">Dark gradient hero, rounded cards, editorial type.</p>
                <div class="mt-4 text-sm font-semibold text-brand-700 flex items-center gap-1">
                    View menu
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="transition group-hover:translate-x-0.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </div>
            </a>
            <a href="{{ url('/urban-bites-cafe') }}" target="_blank" class="group bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Minimal</div>
                <div class="font-display font-bold text-xl mt-1">Urban Bites Cafe</div>
                <p class="text-sm text-stone-600 mt-2">White, huge type, generous whitespace.</p>
                <div class="mt-4 text-sm font-semibold text-brand-700 flex items-center gap-1">
                    View menu
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="transition group-hover:translate-x-0.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </div>
            </a>
            <a href="{{ url('/mithai-chai-corner') }}" target="_blank" class="group bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card hover:shadow-pop transition">
                <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Classic</div>
                <div class="font-display font-bold text-xl mt-1">Mithai &amp; Chai Corner</div>
                <p class="text-sm text-stone-600 mt-2">Cream, serif, traditional menu feel.</p>
                <div class="mt-4 text-sm font-semibold text-brand-700 flex items-center gap-1">
                    View menu
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="transition group-hover:translate-x-0.5"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
                </div>
            </a>
        </div>
    </div>
</section>

{{-- Pricing --}}
<section id="pricing" class="bg-white border-y border-stone-200 py-20">
    <div class="max-w-6xl mx-auto px-6">
        <div class="max-w-2xl">
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Simple pricing</div>
            <h2 class="font-display text-3xl md:text-4xl font-bold tracking-tight mt-2">Pay monthly. Cancel any time.</h2>
            <p class="text-stone-600 mt-4">Start free for 30 days. No credit card. No strings.</p>
        </div>

        <div class="mt-12 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach ($plans as $plan)
                @php $isFeatured = $plan->slug === 'basic'; @endphp
                <div @class([
                    'rounded-2xl p-6 flex flex-col',
                    'bg-stone-900 text-white ring-2 ring-brand-500 shadow-pop' => $isFeatured,
                    'bg-stone-50 ring-1 ring-stone-200' => ! $isFeatured,
                ])>
                    <div class="flex items-center justify-between">
                        <div @class(['font-display font-bold text-lg', 'text-white' => $isFeatured])>{{ $plan->name }}</div>
                        @if ($isFeatured)
                            <span class="text-[10px] font-semibold tracking-wider uppercase bg-brand-500 text-stone-950 px-2 py-0.5 rounded-full">Most popular</span>
                        @endif
                    </div>
                    <div class="mt-3 flex items-baseline gap-1">
                        <span @class(['font-display text-3xl font-bold', 'text-white' => $isFeatured])>Rs. {{ number_format((float) $plan->price, 0) }}</span>
                        <span @class(['text-xs', 'text-stone-400' => $isFeatured, 'text-stone-500' => ! $isFeatured])>/ month</span>
                    </div>
                    <div @class(['text-xs mt-1', 'text-stone-400' => $isFeatured, 'text-stone-500' => ! $isFeatured])>
                        {{ $plan->max_items ? $plan->max_items . ' menu items' : 'Unlimited items' }}
                    </div>
                    <ul @class(['mt-5 space-y-2 text-sm flex-1', 'text-stone-200' => $isFeatured, 'text-stone-700' => ! $isFeatured])>
                        @foreach ((array) $plan->features as $feature)
                            <li class="flex items-start gap-2">
                                <svg @class(['shrink-0 mt-0.5', 'text-brand-400' => $isFeatured, 'text-emerald-600' => ! $isFeatured]) width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                    <a href="{{ route('register') }}" @class([
                        'mt-6 h-10 rounded-lg font-semibold text-sm flex items-center justify-center transition',
                        'bg-brand-500 hover:bg-brand-400 text-stone-950' => $isFeatured,
                        'bg-white ring-1 ring-stone-300 hover:bg-stone-100 text-stone-900' => ! $isFeatured,
                    ])>
                        Start free
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

{{-- CTA --}}
<section class="py-20">
    <div class="max-w-4xl mx-auto px-6 text-center">
        <h2 class="font-display text-3xl md:text-4xl font-bold tracking-tight">
            Put your menu online this afternoon.
        </h2>
        <p class="text-stone-600 mt-4 text-lg max-w-xl mx-auto">
            30 days free. No card needed. Set up in 10 minutes and start seeing scans come in.
        </p>
        <div class="mt-8 flex flex-wrap items-center gap-3 justify-center">
            <a href="{{ route('register') }}" class="h-12 px-6 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold flex items-center gap-2 shadow-sm">
                Create your free account
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
            </a>
            <a href="{{ route('login') }}" class="h-12 px-6 rounded-lg bg-white ring-1 ring-stone-200 hover:bg-stone-100 font-semibold flex items-center">
                I already have one
            </a>
        </div>
    </div>
</section>

{{-- Footer --}}
<footer class="border-t border-stone-200 py-10">
    <div class="max-w-6xl mx-auto px-6 flex flex-wrap items-center justify-between gap-4 text-sm text-stone-500">
        <div class="flex items-center gap-3">
            <div class="h-7 w-7 rounded-md bg-gradient-to-br from-brand-500 to-brand-700 grid place-items-center text-white">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
            </div>
            <span class="font-semibold text-stone-700">{{ config('app.name') }}</span>
            <span class="text-stone-400">·</span>
            <span>Made in Lahore.</span>
        </div>
        <div class="text-xs">© {{ date('Y') }} · Digital menus for Pakistani restaurants.</div>
    </div>
</footer>

</body>
</html>
