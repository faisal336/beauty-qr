@php
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;

    $initials = Str::of($restaurant->name)->split('/\s+/')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('');
    $phone = preg_replace('/\D/', '', (string) $restaurant->whatsapp ?: (string) $restaurant->phone);
    $waUrl = $phone ? 'https://wa.me/'.$phone.'?text='.urlencode("Hi, I'd like to order from {$restaurant->name}") : null;
@endphp

<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="theme-color" content="#0c0a09">
<title>{{ $restaurant->name }} — Menu</title>
<meta name="description" content="{{ $restaurant->description ?? 'Scan to view our menu and order on WhatsApp.' }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
    html { scroll-behavior: smooth; background: #0c0a09; }
    body { background: #0c0a09; }
    section[id^="category-"] { scroll-margin-top: 96px; }

    /* ——— Grain texture overlay ——— */
    .grain::before {
        content: ""; position: absolute; inset: 0; pointer-events: none; opacity: .12; mix-blend-mode: overlay;
        background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='200' height='200'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='0.9' numOctaves='3' stitchTiles='stitch'/><feColorMatrix values='0 0 0 0 0.8  0 0 0 0 0.5  0 0 0 0 0.2  0 0 0 0.8 0'/></filter><rect width='100%25' height='100%25' filter='url(%23n)'/></svg>");
    }

    /* ——— Progress + sticky header ——— */
    .scroll-progress { position: fixed; top: 0; left: 0; height: 2px; width: 0; z-index: 60;
        background: linear-gradient(90deg, #fbbf24, #d97706); transition: width .1s linear; box-shadow: 0 0 8px rgba(251,191,36,.4); }
    .sticky-header { position: fixed; top: 0; left: 0; right: 0; z-index: 50;
        background: rgba(12, 10, 9, 0.7); backdrop-filter: blur(20px) saturate(180%); -webkit-backdrop-filter: blur(20px) saturate(180%);
        border-bottom: 1px solid rgba(255,255,255,.08);
        transform: translateY(-100%); transition: transform .5s cubic-bezier(.16,1,.3,1); }
    .sticky-header.is-visible { transform: translateY(0); }

    /* ——— Hero ——— */
    .hero { position: relative; min-height: 88vh; overflow: hidden; isolation: isolate;
        background: radial-gradient(ellipse at top, #1c1917 0%, #0c0a09 70%); }

    .orb { position: absolute; border-radius: 50%; filter: blur(80px); will-change: transform; pointer-events: none; }
    .orb-1 { width: 70%; height: 70%; top: -20%; left: -15%; background: #fbbf24; opacity: .55; animation: drift1 20s ease-in-out infinite alternate; }
    .orb-2 { width: 60%; height: 60%; bottom: -20%; right: -15%; background: #dc2626; opacity: .35; animation: drift2 24s ease-in-out infinite alternate; }
    .orb-3 { width: 50%; height: 50%; top: 25%; right: 20%; background: #f59e0b; opacity: .28; animation: drift3 28s ease-in-out infinite alternate; }

    @keyframes drift1 { from { transform: translate3d(0,0,0) scale(1); } to { transform: translate3d(15%, 10%, 0) scale(1.2); } }
    @keyframes drift2 { from { transform: translate3d(0,0,0) scale(1); } to { transform: translate3d(-12%, -15%, 0) scale(1.25); } }
    @keyframes drift3 { from { transform: translate3d(0,0,0) scale(.9); } to { transform: translate3d(-18%, 12%, 0) scale(1.15); } }

    .hero-content { position: relative; z-index: 2; transform: translateY(var(--parallax, 0px)) scale(var(--hero-scale, 1));
        opacity: var(--hero-opacity, 1); transition: transform .1s linear, opacity .15s linear; }

    /* Editorial display type */
    .display-serif { font-family: 'Playfair Display', 'Space Grotesk', Georgia, serif; font-weight: 700; letter-spacing: -0.02em; }

    .mega-title { font-size: clamp(48px, 11vw, 104px); line-height: 0.95; }

    /* Gradient text */
    .gradient-text { background: linear-gradient(135deg, #fde68a 0%, #fbbf24 40%, #d97706 100%);
        -webkit-background-clip: text; background-clip: text; color: transparent; }

    .text-gold { color: #fbbf24; }
    .meta-divider { color: rgba(255,255,255,.25); }

    /* Status pill */
    .status-pill { background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.1); backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px); }

    /* Logo with glow */
    .logo-glow { box-shadow: 0 0 0 1px rgba(251,191,36,.15), 0 10px 40px -10px rgba(251,191,36,.5),
        inset 0 1px 0 rgba(255,255,255,.1); }

    /* Scroll indicator */
    .scroll-hint { animation: bounce-slow 2.2s cubic-bezier(.16,1,.3,1) infinite; }
    @keyframes bounce-slow {
        0%, 100% { transform: translateY(0); opacity: .4; }
        50% { transform: translateY(8px); opacity: 1; }
    }

    /* Marquee */
    .marquee { display: flex; gap: 3rem; white-space: nowrap; animation: marquee 40s linear infinite; }
    @keyframes marquee { from { transform: translateX(0); } to { transform: translateX(-50%); } }
    .marquee-item { display: flex; align-items: center; gap: 1rem; font-family: 'Playfair Display', serif; font-style: italic; font-size: 1.1rem; color: rgba(255,255,255,.55); }

    /* Category chips */
    .cat-chip { background: rgba(255,255,255,.04); border: 1px solid rgba(255,255,255,.08); color: rgba(255,255,255,.7);
        transition: all .3s cubic-bezier(.16,1,.3,1); }
    .cat-chip:hover { color: #fff; border-color: rgba(255,255,255,.25); }
    .cat-chip.is-active { background: #fff; border-color: #fff; color: #0c0a09; transform: scale(1.05);
        box-shadow: 0 0 24px rgba(251,191,36,.3); }

    /* Chapter marker — outlined numeral */
    .chapter-num { font-family: 'Playfair Display', serif; font-weight: 400; font-style: italic;
        font-size: clamp(56px, 13vw, 120px); line-height: 1; letter-spacing: -0.03em;
        color: transparent; -webkit-text-stroke: 1.5px rgba(251, 191, 36, 0.5);
        text-stroke: 1.5px rgba(251, 191, 36, 0.5); }
    .chapter-line { height: 1px; background: linear-gradient(90deg, rgba(251,191,36,.4), transparent); }
    .chapter-title { font-family: 'Space Grotesk', sans-serif; font-weight: 700; letter-spacing: -0.02em; font-size: clamp(28px, 5.5vw, 48px); }
    .chapter-meta { font-family: 'Inter', sans-serif; font-size: 11px; letter-spacing: 3px; text-transform: uppercase; color: rgba(255,255,255,.4); }

    /* Decorative letter placeholder for items without photos */
    .letter-placeholder { position: absolute; inset: 0; display: grid; place-items: center; }
    .letter-placeholder span { font-family: 'Playfair Display', serif; font-style: italic;
        font-size: clamp(60px, 14vw, 120px); color: rgba(255,255,255,.12);
        -webkit-text-stroke: 1px rgba(255,255,255,.08); letter-spacing: -0.04em; }
    .feature-card .letter-placeholder span { font-size: clamp(80px, 18vw, 180px); }

    /* Feature card */
    .feature-card { position: relative; border-radius: 20px; overflow: hidden; cursor: pointer;
        background: #1c1917; transition: transform .5s cubic-bezier(.16,1,.3,1), box-shadow .5s; }
    .feature-card:hover { transform: translateY(-4px); box-shadow: 0 30px 60px -20px rgba(0,0,0,.6); }
    .feature-card .feature-img { transition: transform 1.4s cubic-bezier(.16,1,.3,1); }
    .feature-card:hover .feature-img { transform: scale(1.08); }
    .feature-overlay { position: absolute; inset: 0; background: linear-gradient(180deg, transparent 35%, rgba(12,10,9,.4) 65%, rgba(12,10,9,.95) 100%); }
    .feature-gradient-placeholder { background: linear-gradient(135deg, #b45309 0%, #7c2d12 50%, #431407 100%); }

    /* Item cards */
    .item-card { position: relative; border-radius: 16px; overflow: hidden; background: #1c1917; cursor: pointer;
        transition: transform .45s cubic-bezier(.16,1,.3,1), box-shadow .45s; }
    .item-card:hover { transform: translateY(-3px); box-shadow: 0 20px 40px -15px rgba(0,0,0,.5), 0 0 0 1px rgba(251,191,36,.15); }
    .item-card .item-img { transition: transform 1.2s cubic-bezier(.16,1,.3,1); }
    .item-card:hover .item-img { transform: scale(1.06); }
    .item-img-placeholder { background: linear-gradient(135deg, #b45309 0%, #7c2d12 70%); position: relative; }
    .item-img-placeholder::after { content: ""; position: absolute; inset: 0;
        background: radial-gradient(circle at 30% 30%, rgba(255,255,255,.15), transparent 55%); }

    .price-chip { font-family: 'Playfair Display', serif; font-weight: 600; font-size: 18px;
        background: linear-gradient(135deg, rgba(251,191,36,.15), rgba(217,119,6,.08));
        border: 1px solid rgba(251,191,36,.25); color: #fde68a; padding: 4px 12px; border-radius: 999px; white-space: nowrap; }

    /* Reveal animations */
    .reveal { opacity: 0; transform: translateY(28px) scale(.98); transition: opacity .9s cubic-bezier(.16,1,.3,1), transform .9s cubic-bezier(.16,1,.3,1); will-change: opacity, transform; }
    .reveal.is-visible { opacity: 1; transform: translateY(0) scale(1); }
    .reveal-stagger > .reveal { transition-delay: calc(var(--i, 0) * 70ms); }

    /* Modal */
    .modal-backdrop { position: fixed; inset: 0; z-index: 80; background: rgba(12,10,9,.8); backdrop-filter: blur(12px);
        -webkit-backdrop-filter: blur(12px); opacity: 0; pointer-events: none; transition: opacity .4s; }
    .modal-backdrop.is-open { opacity: 1; pointer-events: auto; }
    .modal { position: fixed; left: 50%; bottom: 0; z-index: 81; width: 100%; max-width: 640px; transform: translate(-50%, 100%);
        transition: transform .55s cubic-bezier(.16,1,.3,1); max-height: 92vh; overflow-y: auto;
        background: #1c1917; border-radius: 24px 24px 0 0; box-shadow: 0 -20px 60px rgba(0,0,0,.6); }
    @media (min-width: 768px) {
        .modal { bottom: auto; top: 50%; transform: translate(-50%, calc(-50% + 40px)); opacity: 0;
            border-radius: 24px; max-height: 90vh; }
        .modal.is-open { transform: translate(-50%, -50%); opacity: 1; }
    }
    @media (max-width: 767px) { .modal.is-open { transform: translate(-50%, 0); } }

    /* WhatsApp CTA pulse */
    .wa-cta { position: relative; }
    .wa-cta::after { content: ""; position: absolute; inset: 0; border-radius: 9999px;
        border: 2px solid #25D366; animation: pulse-ring 2s ease-out infinite; pointer-events: none; }
    @keyframes pulse-ring {
        0% { opacity: .8; transform: scale(1); }
        100% { opacity: 0; transform: scale(1.12); }
    }

    /* Reduce motion */
    @media (prefers-reduced-motion: reduce) {
        .reveal { opacity: 1; transform: none; transition: none; }
        .orb, .marquee, .scroll-hint, .wa-cta::after { animation: none; }
        .hero-content { transform: none; }
        .scroll-progress, .sticky-header { display: none; }
        .feature-card, .item-card { transition: none; }
        html { scroll-behavior: auto; }
    }
</style>
</head>
<body class="h-full antialiased font-sans text-white" x-data="{ detailOpen: false, detail: null }">

<div class="scroll-progress" id="scroll-progress"></div>

{{-- Compact sticky header --}}
<div class="sticky-header" id="sticky-header">
    <div class="max-w-3xl mx-auto px-5 py-3 flex items-center gap-3">
        <div class="h-9 w-9 rounded-full bg-gradient-to-br from-brand-400 to-brand-700 grid place-items-center overflow-hidden shrink-0 logo-glow">
            @if ($restaurant->logo)
                <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="" class="w-full h-full object-cover" />
            @else
                <span class="text-white font-display font-bold text-xs">{{ $initials }}</span>
            @endif
        </div>
        <div class="font-display font-semibold text-sm truncate">{{ $restaurant->name }}</div>
        @if ($waUrl)
            <a href="{{ $waUrl }}" class="ml-auto h-9 px-4 rounded-full bg-[#25D366] hover:bg-[#1eb957] text-stone-950 text-xs font-bold flex items-center gap-1.5 shrink-0">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                Order
            </a>
        @endif
    </div>
</div>

{{-- ═══════════════════════ HERO ═══════════════════════ --}}
<section class="hero grain" id="hero">
    <div class="orb orb-1"></div>
    <div class="orb orb-2"></div>
    <div class="orb orb-3"></div>

    <div class="hero-content absolute inset-0 flex flex-col justify-center px-6 py-16">
        <div class="max-w-3xl mx-auto w-full">

            {{-- Status pill --}}
            <div class="reveal inline-flex items-center gap-2.5 status-pill rounded-full px-4 py-2 text-xs tracking-[2px] uppercase text-white/75 font-medium" style="--i:0">
                <span class="h-1.5 w-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                Open now
                @if ($restaurant->city)
                    <span class="meta-divider">·</span>
                    <span>{{ $restaurant->city }}</span>
                @endif
                @if ($rating['count'] > 0)
                    <span class="meta-divider">·</span>
                    <span class="flex items-center gap-1">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor" class="text-gold"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                        <span data-counter="{{ $rating['avg'] }}" data-decimals="1">0</span>
                    </span>
                @endif
            </div>

            {{-- Logo --}}
            <div class="reveal mt-10" style="--i:1">
                <div class="h-20 w-20 md:h-24 md:w-24 rounded-full bg-gradient-to-br from-white/95 to-white/85 grid place-items-center overflow-hidden logo-glow">
                    @if ($restaurant->logo)
                        <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="{{ $restaurant->name }}" class="w-full h-full object-cover" />
                    @else
                        <div class="text-brand-700 font-display font-bold text-2xl md:text-3xl">{{ $initials }}</div>
                    @endif
                </div>
            </div>

            {{-- Restaurant name — MEGA TITLE --}}
            <h1 class="reveal display-serif mega-title mt-6 text-white" style="--i:2">
                {{ $restaurant->name }}
            </h1>

            {{-- Description --}}
            @if ($restaurant->description)
                <p class="reveal mt-6 md:mt-8 text-base md:text-lg text-white/70 leading-relaxed max-w-lg" style="--i:3">
                    {{ $restaurant->description }}
                </p>
            @endif

            {{-- Mini CTA row --}}
            <div class="reveal mt-10 flex items-center gap-5 text-xs uppercase tracking-[2px] text-white/50 font-medium" style="--i:4">
                @if ($rating['count'] > 0)
                    <div class="flex items-center gap-2">
                        <span class="text-gold">★ {{ $rating['avg'] }}</span>
                        <span>{{ $rating['count'] }} reviews</span>
                    </div>
                    <span class="meta-divider">/</span>
                @endif
                <div>{{ $restaurant->categories->sum(fn($c) => $c->menuItems->count()) }} dishes</div>
                <span class="meta-divider">/</span>
                <div>Est. {{ date('Y', strtotime($restaurant->created_at)) }}</div>
            </div>
        </div>
    </div>

    {{-- Scroll hint --}}
    <div class="absolute bottom-8 left-1/2 -translate-x-1/2 scroll-hint text-center">
        <div class="text-[10px] tracking-[4px] uppercase text-white/40 mb-2">Scroll to explore</div>
        <svg class="mx-auto text-white/40" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M12 5v14M19 12l-7 7-7-7"/></svg>
    </div>
</section>

{{-- Marquee --}}
<div class="border-y border-white/5 py-5 overflow-hidden bg-[#0c0a09]">
    <div class="marquee">
        @for ($m = 0; $m < 2; $m++)
            <span class="marquee-item">✦ Chef's picks</span>
            <span class="marquee-item">✦ House specials</span>
            <span class="marquee-item">✦ Fresh daily</span>
            <span class="marquee-item">✦ Slow-cooked</span>
            <span class="marquee-item">✦ Made with love</span>
            <span class="marquee-item">✦ Order on WhatsApp</span>
        @endfor
    </div>
</div>

{{-- Sticky chips --}}
@if ($restaurant->categories->isNotEmpty())
    <nav class="sticky top-0 z-30 backdrop-blur-xl" style="background: rgba(12,10,9,.85);">
        <div class="hide-scrollbar overflow-x-auto border-b border-white/5">
            <div class="flex items-center gap-2 px-5 py-4 whitespace-nowrap max-w-3xl mx-auto" id="cat-chips">
                @foreach ($restaurant->categories as $category)
                    <a href="#category-{{ $category->id }}" data-chip-for="category-{{ $category->id }}"
                       class="cat-chip px-4 py-1.5 rounded-full text-sm font-medium">
                        {{ $category->name }}
                    </a>
                @endforeach
            </div>
        </div>
    </nav>
@endif

{{-- ═══════════════════════ SECTIONS ═══════════════════════ --}}
<div class="max-w-3xl mx-auto px-5 pb-40">
    @forelse ($restaurant->categories as $catIndex => $category)
        @php
            $featured = $category->menuItems->filter(fn ($i) => $i->is_featured && $i->is_available)->values();
            $regular  = $category->menuItems->reject(fn ($i) => $i->is_featured && $i->is_available)->values();
            $chapter = str_pad($catIndex + 1, 2, '0', STR_PAD_LEFT);
        @endphp

        <section id="category-{{ $category->id }}" class="pt-20 md:pt-28 scroll-mt-24 reveal-stagger">
            {{-- Chapter marker --}}
            <div class="flex items-center gap-4 mb-10 reveal" style="--i:0">
                <div class="chapter-num">{{ $chapter }}</div>
                <div class="flex-1 min-w-0">
                    <div class="chapter-meta mb-2">Chapter {{ $chapter }}</div>
                    <h2 class="chapter-title text-white">{{ $category->name }}</h2>
                </div>
                <div class="chapter-line flex-1 hidden sm:block"></div>
                <div class="text-xs tracking-[2px] uppercase text-white/40 font-medium whitespace-nowrap">{{ $category->menuItems->count() }} dishes</div>
            </div>

            {{-- Featured items (full-width hero cards) --}}
            @foreach ($featured as $itemIndex => $item)
                @php
                    $detail = json_encode([
                        'name'        => $item->name,
                        'description' => $item->description,
                        'price'       => (float) $item->price,
                        'image'       => $item->image ? Storage::disk('public')->url($item->image) : null,
                        'featured'    => true,
                    ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT);
                @endphp
                <article class="feature-card reveal mb-5" style="--i:{{ $itemIndex + 1 }}"
                         @click="detail = {{ $detail }}; detailOpen = true">
                    <div class="aspect-[16/9] md:aspect-[21/9] relative">
                        @if ($item->image)
                            <img class="feature-img absolute inset-0 w-full h-full object-cover" src="{{ Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" loading="lazy" />
                        @else
                            <div class="feature-img absolute inset-0 feature-gradient-placeholder"></div>
                            <div class="letter-placeholder"><span>{{ mb_substr($item->name, 0, 1) }}</span></div>
                        @endif
                        <div class="feature-overlay"></div>

                        <div class="absolute top-5 left-5 flex items-center gap-2">
                            <span class="text-[10px] font-bold tracking-[2px] uppercase text-stone-950 bg-gradient-to-r from-brand-300 to-brand-500 px-3 py-1.5 rounded-full">✦ Featured</span>
                        </div>

                        <div class="absolute bottom-6 left-6 right-6 flex items-end justify-between gap-4">
                            <div class="min-w-0">
                                <h3 class="display-serif text-3xl md:text-4xl text-white leading-tight">{{ $item->name }}</h3>
                                @if ($item->description)
                                    <p class="text-sm md:text-base text-white/75 mt-2 max-w-md line-clamp-2">{{ $item->description }}</p>
                                @endif
                            </div>
                            <div class="price-chip shrink-0 text-base md:text-xl">Rs. {{ number_format((float) $item->price, 0) }}</div>
                        </div>
                    </div>
                </article>
            @endforeach

            {{-- Regular items grid --}}
            @if ($regular->isNotEmpty())
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-2">
                    @foreach ($regular as $itemIndex => $item)
                        @php
                            $isHero = $regular->count() >= 3 && $itemIndex === 0;
                            $detail = json_encode([
                                'name'        => $item->name,
                                'description' => $item->description,
                                'price'       => (float) $item->price,
                                'image'       => $item->image ? Storage::disk('public')->url($item->image) : null,
                                'featured'    => false,
                            ], JSON_UNESCAPED_UNICODE | JSON_HEX_APOS | JSON_HEX_QUOT);
                        @endphp
                        <article
                            class="item-card reveal {{ $isHero ? 'sm:col-span-2' : '' }} {{ ! $item->is_available ? 'opacity-50 grayscale pointer-events-none' : '' }}"
                            style="--i:{{ $featured->count() + $itemIndex + 1 }}"
                            @if ($item->is_available)
                                @click="detail = {{ $detail }}; detailOpen = true"
                            @endif>
                            <div class="{{ $isHero ? 'aspect-[16/9]' : 'aspect-[4/3]' }} relative overflow-hidden">
                                @if ($item->image)
                                    <img class="item-img absolute inset-0 w-full h-full object-cover" src="{{ Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" loading="lazy" />
                                @else
                                    <div class="item-img absolute inset-0 item-img-placeholder"></div>
                                    <div class="letter-placeholder"><span>{{ mb_substr($item->name, 0, 1) }}</span></div>
                                @endif
                                <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent"></div>
                                @unless ($item->is_available)
                                    <div class="absolute top-3 right-3 text-[10px] font-bold tracking-[1.5px] uppercase text-white/70 bg-black/60 backdrop-blur px-2.5 py-1 rounded-full">Unavailable</div>
                                @endunless
                            </div>
                            <div class="p-4 pb-5">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-display font-bold text-white leading-tight {{ $isHero ? 'text-lg' : '' }}">{{ $item->name }}</h3>
                                    <div class="price-chip shrink-0">Rs. {{ number_format((float) $item->price, 0) }}</div>
                                </div>
                                @if ($item->description)
                                    <p class="text-sm text-white/60 mt-2 leading-relaxed line-clamp-2">{{ $item->description }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>
    @empty
        <section class="pt-20 text-center reveal">
            <div class="mx-auto h-14 w-14 rounded-xl bg-brand-500/15 text-brand-300 grid place-items-center mb-4">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14z"/><path d="M8 7h8M8 11h6"/></svg>
            </div>
            <h2 class="display-serif text-3xl text-white">Menu is on its way</h2>
            <p class="text-white/60 mt-3 max-w-sm mx-auto">This restaurant is setting up. Check back soon.</p>
        </section>
    @endforelse

    {{-- Reviews --}}
    <section id="reviews" class="pt-24 reveal">
        <div class="flex items-center gap-4 mb-10">
            <div class="chapter-num">✦</div>
            <div class="flex-1">
                <div class="chapter-meta mb-2">Guest book</div>
                <h2 class="chapter-title text-white">Reviews</h2>
            </div>
            <div class="chapter-line flex-1 hidden sm:block"></div>
            @if ($rating['count'] > 0)
                <div class="text-xs tracking-[2px] uppercase text-white/40 font-medium whitespace-nowrap">
                    ★ {{ $rating['avg'] }} · {{ $rating['count'] }}
                </div>
            @endif
        </div>

        <div class="bg-[#1c1917] rounded-2xl p-6 md:p-8 border border-white/5">
            <livewire:reviews.feed :restaurant="$restaurant" theme="modern" />

            <div class="mt-10 pt-8 border-t border-white/5">
                <livewire:reviews.form :restaurant="$restaurant" theme="modern" />
            </div>
        </div>
    </section>

    <footer class="mt-24 text-center text-xs text-white/30 tracking-[2px] uppercase reveal">
        Powered by <span class="font-semibold text-white/60">{{ config('app.name') }}</span>
    </footer>
</div>

{{-- ═══════════════════════ FLOATING ORDER BAR ═══════════════════════ --}}
@if ($restaurant->phone || $waUrl)
    <div class="fixed bottom-0 inset-x-0 z-40 px-4 pb-5 pt-10 pointer-events-none"
         style="background: linear-gradient(to top, #0c0a09 60%, rgba(12,10,9,.95) 80%, transparent);">
        <div class="max-w-3xl mx-auto flex items-center gap-3 pointer-events-auto">
            @if ($restaurant->phone)
                <a href="tel:{{ $restaurant->phone }}" class="h-14 w-14 rounded-full bg-white/5 ring-1 ring-white/10 backdrop-blur grid place-items-center text-white hover:bg-white/10 transition hover:scale-105 shrink-0" aria-label="Call">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.88.33 1.74.63 2.56a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.52-1.21a2 2 0 0 1 2.11-.45c.82.3 1.68.51 2.56.63A2 2 0 0 1 22 16.92z"/></svg>
                </a>
            @endif
            @if ($waUrl)
                <a href="{{ $waUrl }}" class="wa-cta flex-1 h-14 rounded-full bg-[#25D366] hover:bg-[#1eb957] text-stone-950 font-bold flex items-center justify-center gap-2 shadow-xl transition hover:scale-[1.02]">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2zm5.75 14.14c-.24.68-1.4 1.3-1.93 1.34-.49.05-1.1.2-3.73-.79-3.13-1.18-5.13-4.41-5.29-4.62-.16-.21-1.27-1.68-1.27-3.2 0-1.52.8-2.27 1.08-2.58.28-.31.61-.38.82-.38h.59c.19 0 .44-.07.69.52.24.58.83 2.01.9 2.16.07.15.12.33.02.52-.1.19-.15.31-.29.48-.14.16-.3.37-.43.49-.14.14-.29.29-.12.56.16.28.72 1.2 1.56 1.94 1.07.95 1.98 1.24 2.27 1.38.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.28.38-.23.64-.14.26.09 1.66.78 1.94.92.28.14.47.21.54.33.07.12.07.71-.17 1.39z"/></svg>
                    Order on WhatsApp
                </a>
            @endif
        </div>
    </div>
@endif

{{-- ═══════════════════════ DETAIL MODAL ═══════════════════════ --}}
<div class="modal-backdrop" :class="{ 'is-open': detailOpen }" @click="detailOpen = false"></div>
<div class="modal" :class="{ 'is-open': detailOpen }" x-show="detail" x-cloak>
    <template x-if="detail">
        <div>
            {{-- Drag handle (mobile visual cue) --}}
            <div class="md:hidden sticky top-0 pt-3 pb-1 flex justify-center bg-[#1c1917] z-10 rounded-t-3xl">
                <div class="h-1 w-10 bg-white/20 rounded-full"></div>
            </div>

            {{-- Close button (desktop) --}}
            <button @click="detailOpen = false" class="hidden md:grid absolute top-4 right-4 h-10 w-10 rounded-full bg-white/10 hover:bg-white/20 place-items-center text-white z-20" aria-label="Close">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            </button>

            {{-- Photo --}}
            <div class="relative aspect-[16/10] feature-gradient-placeholder overflow-hidden">
                <template x-if="detail?.image">
                    <img :src="detail.image" :alt="detail.name" class="absolute inset-0 w-full h-full object-cover" />
                </template>
                <template x-if="!detail?.image && detail?.name">
                    <div class="letter-placeholder"><span x-text="detail.name.charAt(0)"></span></div>
                </template>
                <div class="absolute inset-0 bg-gradient-to-t from-[#1c1917] via-transparent to-transparent"></div>
                <template x-if="detail?.featured">
                    <span class="absolute top-5 left-5 text-[10px] font-bold tracking-[2px] uppercase text-stone-950 bg-gradient-to-r from-brand-300 to-brand-500 px-3 py-1.5 rounded-full">✦ Featured</span>
                </template>
            </div>

            {{-- Content --}}
            <div class="p-6 md:p-8">
                <h3 class="display-serif text-3xl md:text-4xl text-white leading-tight" x-text="detail?.name"></h3>

                <div class="mt-5 flex items-baseline gap-3">
                    <div class="display-serif text-3xl md:text-4xl gradient-text font-bold">
                        Rs. <span x-text="detail ? Number(detail.price).toLocaleString('en-US') : ''"></span>
                    </div>
                </div>

                <template x-if="detail?.description">
                    <p class="mt-6 text-base text-white/70 leading-relaxed" x-text="detail?.description"></p>
                </template>

                @if ($waUrl)
                    <a :href="'{{ $waUrl }}'.replace(encodeURIComponent('{{ $restaurant->name }}'), encodeURIComponent(detail?.name || '{{ $restaurant->name }}'))"
                       class="mt-8 w-full h-14 rounded-full bg-[#25D366] hover:bg-[#1eb957] text-stone-950 font-bold flex items-center justify-center gap-2">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                        Order this on WhatsApp
                    </a>
                @endif
            </div>
        </div>
    </template>
</div>

<script>
(function(){
    const reduced = matchMedia('(prefers-reduced-motion: reduce)').matches;
    const progress = document.getElementById('scroll-progress');
    const hero = document.getElementById('hero');
    const stickyHeader = document.getElementById('sticky-header');

    let ticking = false;
    function onScroll() {
        if (ticking) return;
        ticking = true;
        requestAnimationFrame(() => {
            const y = window.scrollY;
            const max = document.body.scrollHeight - window.innerHeight;
            if (progress) progress.style.width = ((max > 0 ? y / max : 0) * 100) + '%';

            if (!reduced && hero) {
                const hc = hero.querySelector('.hero-content');
                const vh = window.innerHeight;
                if (hc) {
                    if (y < vh) {
                        const t = Math.min(y / vh, 1);
                        hc.style.setProperty('--parallax', (y * 0.5) + 'px');
                        hc.style.setProperty('--hero-opacity', Math.max(0, 1 - t * 1.4));
                        hc.style.setProperty('--hero-scale', (1 - t * 0.06).toFixed(3));
                    }
                }
            }

            if (stickyHeader && hero) stickyHeader.classList.toggle('is-visible', y > hero.offsetHeight * 0.8);
            ticking = false;
        });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (!('IntersectionObserver' in window)) {
        document.querySelectorAll('.reveal').forEach(el => el.classList.add('is-visible'));
        return;
    }

    const revealIO = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('is-visible'); revealIO.unobserve(e.target); }
        });
    }, { threshold: 0.1, rootMargin: '0px 0px -60px 0px' });
    document.querySelectorAll('.reveal').forEach(el => revealIO.observe(el));

    const chips = new Map();
    document.querySelectorAll('[data-chip-for]').forEach(el => chips.set(el.dataset.chipFor, el));
    if (chips.size > 0) {
        const centerChip = (chip) => {
            const scroller = chip.parentElement;
            if (!scroller) return;
            const s = scroller.getBoundingClientRect();
            const c = chip.getBoundingClientRect();
            const target = scroller.scrollLeft + (c.left - s.left) - (s.width / 2) + (c.width / 2);
            scroller.scrollTo({ left: target, behavior: 'smooth' });
        };
        const chipIO = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    chips.forEach(c => c.classList.remove('is-active'));
                    const chip = chips.get(e.target.id);
                    if (chip) {
                        chip.classList.add('is-active');
                        centerChip(chip);
                    }
                }
            });
        }, { rootMargin: '-40% 0px -55% 0px' });
        document.querySelectorAll('section[id^="category-"]').forEach(s => chipIO.observe(s));
    }

    const counters = document.querySelectorAll('[data-counter]');
    if (counters.length && !reduced) {
        const cio = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                const el = e.target, target = parseFloat(el.dataset.counter), dp = parseInt(el.dataset.decimals || '0', 10);
                const start = performance.now();
                (function tick(now) {
                    const t = Math.min((now - start) / 1200, 1);
                    el.textContent = (target * (1 - Math.pow(1 - t, 3))).toFixed(dp);
                    if (t < 1) requestAnimationFrame(tick); else el.textContent = target.toFixed(dp);
                })(start);
                cio.unobserve(el);
            });
        }, { threshold: 0.5 });
        counters.forEach(c => cio.observe(c));
    } else {
        counters.forEach(c => { c.textContent = parseFloat(c.dataset.counter).toFixed(parseInt(c.dataset.decimals || '0', 10)); });
    }

    // Lock body scroll when modal is open
    const body = document.body;
    new MutationObserver(() => {
        const open = document.querySelector('.modal.is-open');
        body.style.overflow = open ? 'hidden' : '';
    }).observe(document.querySelector('.modal'), { attributes: true, attributeFilter: ['class'] });
})();
</script>

</body>
</html>
