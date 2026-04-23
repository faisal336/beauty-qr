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
<meta name="theme-color" content="#faf7f2">
<title>{{ $restaurant->name }} — Menu</title>
<meta name="description" content="{{ $restaurant->description ?? 'Our menu, served fresh.' }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
    html { scroll-behavior: smooth; }
    body { background: #faf7f2; color: #3f2d1c; }
    section[id^="category-"] { scroll-margin-top: 80px; }
    .dotted-leader { flex: 1; border-bottom: 1px dotted #a8866644; margin: 0 .6rem 4px; }
    .ornament { color: #b45309; letter-spacing: 10px; font-size: 10px; }
    .cat-chip.is-active { color:#78350f; border-bottom-color:#78350f; }

    /* Scroll progress (subtle amber) */
    .scroll-progress { position: fixed; top: 0; left: 0; height: 2px; width: 0; z-index: 50;
        background: linear-gradient(90deg, #fbbf24, #92400e); transition: width .1s linear; }

    /* Reveal — elegant fade-up, slower and more restrained */
    .reveal { opacity: 0; transform: translateY(20px); transition: opacity 1s ease, transform 1s ease; will-change: opacity, transform; }
    .reveal.is-visible { opacity: 1; transform: translateY(0); }
    .reveal-stagger > .reveal { transition-delay: calc(var(--i, 0) * 80ms); }

    /* Ornament — gentle scale reveal */
    .ornament-reveal { opacity: 0; transform: scale(.6); transition: opacity .8s ease .2s, transform .8s cubic-bezier(.34,1.56,.64,1) .2s; letter-spacing: 2px; }
    .reveal.is-visible .ornament-reveal { opacity: 1; transform: scale(1); letter-spacing: 10px; }

    /* Subtle header parallax */
    .hero-content { transform: translateY(var(--parallax, 0px)); transition: transform .1s linear; }

    /* Compact sticky header — amber bar */
    .sticky-header { position: fixed; top: 0; left: 0; right: 0; z-index: 40;
        background: rgba(250, 247, 242, 0.92); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid #e9dfce; transform: translateY(-100%); transition: transform .4s ease; }
    .sticky-header.is-visible { transform: translateY(0); }

    /* Item — gentle underline glow on reveal */
    .item-name { position: relative; display: inline; }
    .item-row { transition: transform .3s ease; }
    .item-row:hover { transform: translateX(2px); }

    @media (prefers-reduced-motion: reduce) {
        .reveal, .ornament-reveal { opacity: 1; transform: none; transition: none; }
        .hero-content { transform: none; }
        .scroll-progress, .sticky-header { display: none; }
        html { scroll-behavior: auto; }
    }
</style>
</head>
<body class="h-full antialiased font-sans">

{{-- Scroll progress bar --}}
<div class="scroll-progress" id="scroll-progress"></div>

{{-- Compact sticky header --}}
<div class="sticky-header" id="sticky-header">
    <div class="max-w-2xl mx-auto px-6 py-3 flex items-center gap-3">
        <div class="h-8 w-8 rounded-full bg-amber-900 text-amber-50 grid place-items-center font-serif text-xs font-bold overflow-hidden shrink-0">
            @if ($restaurant->logo)
                <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="" class="w-full h-full object-cover" />
            @else
                {{ $initials }}
            @endif
        </div>
        <div class="font-serif font-semibold text-amber-950 text-sm truncate">{{ $restaurant->name }}</div>
        @if ($waUrl)
            <a href="{{ $waUrl }}" class="ml-auto h-8 px-3 rounded-full bg-amber-900 hover:bg-amber-950 text-amber-50 font-serif text-xs font-semibold flex items-center gap-1.5 shrink-0">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                Order
            </a>
        @endif
    </div>
</div>

<div class="max-w-2xl mx-auto min-h-screen pb-28">

    {{-- Elegant centered header --}}
    <header class="px-6 pt-12 pb-10 text-center" id="hero">
        <div class="hero-content">
            <div class="reveal" style="--i:0">
                @if ($restaurant->logo)
                    <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="{{ $restaurant->name }}" class="mx-auto h-20 w-20 rounded-full object-cover ring-2 ring-amber-800/20 shadow-sm mb-5" />
                @else
                    <div class="mx-auto h-20 w-20 rounded-full bg-amber-900 text-amber-50 grid place-items-center font-serif text-2xl font-bold ring-2 ring-amber-800/20 shadow-sm mb-5">{{ $initials }}</div>
                @endif
            </div>

            <div class="reveal" style="--i:1">
                <div class="ornament mb-3"><span class="ornament-reveal">✦ ✦ ✦</span></div>
                <h1 class="font-serif text-4xl font-bold tracking-tight text-amber-950 leading-tight">{{ $restaurant->name }}</h1>

                @if ($restaurant->description)
                    <p class="font-serif italic text-amber-900/70 mt-4 max-w-md mx-auto leading-relaxed">{{ $restaurant->description }}</p>
                @endif
            </div>

            <div class="reveal mt-5 flex items-center justify-center gap-3 text-xs uppercase tracking-widest text-amber-900/60 font-medium" style="--i:2">
                @if ($restaurant->city)
                    <span>{{ $restaurant->city }}</span>
                @endif
                @if ($rating['count'] > 0)
                    <span class="text-amber-800">·</span>
                    <span class="flex items-center gap-1 text-amber-900">
                        <svg width="10" height="10" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                        <span data-counter="{{ $rating['avg'] }}" data-decimals="1">0</span> · {{ $rating['count'] }}
                    </span>
                @endif
            </div>
        </div>
    </header>

    {{-- Category chips (minimal underline style) --}}
    @if ($restaurant->categories->isNotEmpty())
        <nav class="sticky top-0 z-20 backdrop-blur" style="background: #faf7f2ee; border-bottom: 1px solid #e9dfce;">
            <div class="hide-scrollbar overflow-x-auto">
                <div class="flex items-center gap-6 px-6 py-4 whitespace-nowrap justify-center">
                    @foreach ($restaurant->categories as $category)
                        <a href="#category-{{ $category->id }}"
                           data-chip-for="category-{{ $category->id }}"
                           class="cat-chip font-serif text-sm font-medium text-amber-900/60 border-b border-transparent pb-0.5 hover:text-amber-900 transition">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>
        </nav>
    @endif

    {{-- Sections --}}
    <div class="px-6 pt-10 space-y-14">
        @forelse ($restaurant->categories as $category)
            <section id="category-{{ $category->id }}" class="reveal-stagger">
                <div class="text-center mb-8 reveal" style="--i:0">
                    <div class="ornament mb-2"><span class="ornament-reveal">✦</span></div>
                    <h2 class="font-serif text-3xl font-bold text-amber-950 tracking-tight">{{ $category->name }}</h2>
                    <div class="ornament mt-2"><span class="ornament-reveal">✦</span></div>
                </div>

                <div class="space-y-6">
                    @foreach ($category->menuItems as $itemIndex => $item)
                        <article @class(['item-row relative reveal', 'opacity-50' => ! $item->is_available]) style="--i:{{ $itemIndex + 1 }}">
                            <div class="flex items-baseline gap-2">
                                <h3 class="font-serif text-lg font-semibold text-amber-950 {{ ! $item->is_available ? 'line-through' : '' }}">
                                    {{ $item->name }}
                                    @if ($item->is_featured)
                                        <span class="inline-block ml-1 font-sans text-[10px] font-semibold tracking-wider uppercase text-amber-700">Chef's pick</span>
                                    @endif
                                </h3>
                                <span class="dotted-leader"></span>
                                <span class="font-serif text-lg font-semibold text-amber-950 tabular-nums">Rs. {{ number_format((float) $item->price, 0) }}</span>
                            </div>

                            @if ($item->description)
                                <p class="font-serif italic text-amber-900/70 text-sm mt-1 leading-relaxed pr-16">{{ $item->description }}</p>
                            @endif

                            @unless ($item->is_available)
                                <div class="mt-1 text-[10px] uppercase tracking-widest text-amber-900/50 font-sans font-semibold">Not available today</div>
                            @endunless
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <section class="text-center py-16 reveal">
                <p class="font-serif italic text-amber-900/60">Menu is being prepared. Please check back soon.</p>
            </section>
        @endforelse
    </div>

    {{-- Reviews --}}
    <section id="reviews" class="mt-16 px-6 reveal">
        <div class="text-center mb-8">
            <div class="ornament mb-2"><span class="ornament-reveal">✦</span></div>
            <h2 class="font-serif text-3xl font-bold text-amber-950 tracking-tight">Guest Book</h2>
            <div class="ornament mt-2"><span class="ornament-reveal">✦</span></div>
        </div>

        <livewire:reviews.feed :restaurant="$restaurant" theme="classic" />

        <div class="mt-10">
            <livewire:reviews.form :restaurant="$restaurant" theme="classic" />
        </div>
    </section>

    <footer class="mt-16 px-6 text-center">
        <div class="ornament mb-3">✦ ✦ ✦</div>
        <p class="font-serif italic text-xs text-amber-900/50">Powered by {{ config('app.name') }}</p>
    </footer>
</div>

{{-- Floating CTAs --}}
@if ($restaurant->phone || $waUrl)
    <div class="fixed bottom-0 inset-x-0 z-30 px-4 pb-5 pt-8 pointer-events-none" style="background: linear-gradient(to top, #faf7f2, #faf7f2ee, transparent);">
        <div class="max-w-2xl mx-auto flex items-center gap-2 pointer-events-auto">
            @if ($restaurant->phone)
                <a href="tel:{{ $restaurant->phone }}" class="h-12 w-12 rounded-full bg-amber-50 ring-1 ring-amber-800/20 grid place-items-center shadow-sm" aria-label="Call">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#78350f" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.88.33 1.74.63 2.56a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.52-1.21a2 2 0 0 1 2.11-.45c.82.3 1.68.51 2.56.63A2 2 0 0 1 22 16.92z"/></svg>
                </a>
            @endif
            @if ($waUrl)
                <a href="{{ $waUrl }}" class="flex-1 h-12 rounded-full bg-amber-900 hover:bg-amber-950 text-amber-50 font-serif font-semibold flex items-center justify-center gap-2 shadow-lg">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2zm5.75 14.14c-.24.68-1.4 1.3-1.93 1.34-.49.05-1.1.2-3.73-.79-3.13-1.18-5.13-4.41-5.29-4.62-.16-.21-1.27-1.68-1.27-3.2 0-1.52.8-2.27 1.08-2.58.28-.31.61-.38.82-.38h.59c.19 0 .44-.07.69.52.24.58.83 2.01.9 2.16.07.15.12.33.02.52-.1.19-.15.31-.29.48-.14.16-.3.37-.43.49-.14.14-.29.29-.12.56.16.28.72 1.2 1.56 1.94 1.07.95 1.98 1.24 2.27 1.38.29.14.46.12.63-.07.17-.19.72-.84.91-1.13.19-.28.38-.23.64-.14.26.09 1.66.78 1.94.92.28.14.47.21.54.33.07.12.07.71-.17 1.39z"/></svg>
                    Order on WhatsApp
                </a>
            @endif
        </div>
    </div>
@endif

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
                if (hc && y < hero.offsetHeight) hc.style.setProperty('--parallax', (y * 0.3) + 'px');
            }
            if (stickyHeader && hero) stickyHeader.classList.toggle('is-visible', y > hero.offsetHeight - 40);
            ticking = false;
        });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    onScroll();

    if (!('IntersectionObserver' in window)) {
        document.querySelectorAll('.reveal').forEach(el => el.classList.add('is-visible'));
        return;
    }

    // Reveal on scroll
    const revealIO = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('is-visible'); revealIO.unobserve(e.target); }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal').forEach(el => revealIO.observe(el));

    // Category chip scroll-spy (no scrollIntoView — it hijacks page scroll)
    const chips = new Map();
    document.querySelectorAll('[data-chip-for]').forEach(el => chips.set(el.dataset.chipFor, el));
    if (chips.size > 0) {
        const chipIO = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (e.isIntersecting) {
                    chips.forEach(c => c.classList.remove('is-active'));
                    const chip = chips.get(e.target.id);
                    if (!chip) return;
                    chip.classList.add('is-active');
                    const scroller = chip.parentElement;
                    if (scroller) {
                        const s = scroller.getBoundingClientRect(), c = chip.getBoundingClientRect();
                        scroller.scrollTo({ left: scroller.scrollLeft + (c.left - s.left) - (s.width / 2) + (c.width / 2), behavior: 'smooth' });
                    }
                }
            });
        }, { rootMargin: '-40% 0px -55% 0px' });
        document.querySelectorAll('section[id^="category-"]').forEach(s => chipIO.observe(s));
    }

    // Rating counter
    const counters = document.querySelectorAll('[data-counter]');
    if (counters.length && !reduced) {
        const cio = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                const el = e.target, target = parseFloat(el.dataset.counter), dp = parseInt(el.dataset.decimals || '0', 10);
                const start = performance.now();
                (function tick(now) {
                    const t = Math.min((now - start) / 1000, 1);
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
})();
</script>

</body>
</html>
