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
<meta name="theme-color" content="#ffffff">
<title>{{ $restaurant->name }} — Menu</title>
<meta name="description" content="{{ $restaurant->description ?? 'Our menu.' }}">
@vite(['resources/css/app.css', 'resources/js/app.js'])
<style>
    html { scroll-behavior: smooth; }
    body { background: #ffffff; }
    section[id^="category-"] { scroll-margin-top: 80px; }
    .cat-chip.is-active { color:#111; font-weight:600; }

    /* Ultra-thin scroll progress — black */
    .scroll-progress { position: fixed; top: 0; left: 0; height: 2px; width: 0; z-index: 50;
        background: #0a0a0a; transition: width .1s linear; }

    /* Reveal — subtle, short distance, shorter duration (fits minimal aesthetic) */
    .reveal { opacity: 0; transform: translateY(14px); transition: opacity .55s ease, transform .55s ease; will-change: opacity, transform; }
    .reveal.is-visible { opacity: 1; transform: translateY(0); }
    .reveal-stagger > .reveal { transition-delay: calc(var(--i, 0) * 50ms); }

    /* Hero parallax */
    .hero-content { transform: translateY(var(--parallax, 0px)); transition: transform .1s linear; }

    /* Compact sticky header */
    .sticky-header { position: fixed; top: 0; left: 0; right: 0; z-index: 40;
        background: rgba(255, 255, 255, 0.92); backdrop-filter: blur(10px); -webkit-backdrop-filter: blur(10px);
        border-bottom: 1px solid #e7e5e4; transform: translateY(-100%); transition: transform .35s ease; }
    .sticky-header.is-visible { transform: translateY(0); }

    /* Item photo subtle zoom on hover */
    .item-photo { overflow: hidden; }
    .item-photo img { transition: transform 1s cubic-bezier(.16,1,.3,1); }
    .item-card:hover .item-photo img { transform: scale(1.05); }

    @media (prefers-reduced-motion: reduce) {
        .reveal { opacity: 1; transform: none; transition: none; }
        .hero-content { transform: none; }
        .scroll-progress, .sticky-header { display: none; }
        html { scroll-behavior: auto; }
    }
</style>
</head>
<body class="h-full antialiased font-sans bg-white text-stone-900">

{{-- Scroll progress bar --}}
<div class="scroll-progress" id="scroll-progress"></div>

{{-- Compact sticky header --}}
<div class="sticky-header" id="sticky-header">
    <div class="max-w-xl mx-auto px-6 py-3 flex items-center gap-3">
        <div class="h-8 w-8 rounded-full bg-stone-900 text-white grid place-items-center font-display text-xs font-bold overflow-hidden shrink-0">
            @if ($restaurant->logo)
                <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="" class="w-full h-full object-cover" />
            @else
                {{ $initials }}
            @endif
        </div>
        <div class="font-display font-semibold text-sm truncate">{{ $restaurant->name }}</div>
        @if ($waUrl)
            <a href="{{ $waUrl }}" class="ml-auto h-8 px-3 rounded-full bg-stone-900 hover:bg-black text-white text-xs font-semibold flex items-center gap-1.5 shrink-0">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12.04 2a9.94 9.94 0 0 0-8.58 14.94L2 22l5.22-1.37A9.94 9.94 0 1 0 12.04 2z"/></svg>
                Order
            </a>
        @endif
    </div>
</div>

<div class="max-w-xl mx-auto min-h-screen pb-28">

    {{-- Clean header --}}
    <header class="px-6 pt-12 pb-10" id="hero">
        <div class="hero-content">
            <div class="reveal" style="--i:0">
                @if ($restaurant->logo)
                    <img src="{{ Storage::disk('public')->url($restaurant->logo) }}" alt="{{ $restaurant->name }}" class="h-14 w-14 rounded-full object-cover mb-6" />
                @else
                    <div class="h-14 w-14 rounded-full bg-stone-900 text-white grid place-items-center font-display text-base font-bold mb-6">{{ $initials }}</div>
                @endif
            </div>

            <h1 class="reveal font-display text-4xl font-bold tracking-tight text-stone-900 leading-[1.1]" style="--i:1">{{ $restaurant->name }}</h1>

            @if ($restaurant->description)
                <p class="reveal text-stone-500 mt-4 text-base leading-relaxed max-w-md" style="--i:2">{{ $restaurant->description }}</p>
            @endif

            <div class="reveal mt-5 flex items-center gap-3 text-sm text-stone-500" style="--i:3">
                @if ($restaurant->city)
                    <span>{{ $restaurant->city }}</span>
                @endif
                @if ($rating['count'] > 0)
                    <span class="text-stone-300">·</span>
                    <span class="flex items-center gap-1 text-stone-700 font-medium">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                        <span data-counter="{{ $rating['avg'] }}" data-decimals="1">0</span> <span class="text-stone-400 font-normal">({{ $rating['count'] }})</span>
                    </span>
                @endif
            </div>
        </div>
    </header>

    {{-- Category chips --}}
    @if ($restaurant->categories->isNotEmpty())
        <nav class="sticky top-0 z-20 bg-white/95 backdrop-blur">
            <div class="hide-scrollbar overflow-x-auto">
                <div class="flex items-center gap-6 px-6 py-5 whitespace-nowrap">
                    @foreach ($restaurant->categories as $category)
                        <a href="#category-{{ $category->id }}"
                           data-chip-for="category-{{ $category->id }}"
                           class="cat-chip text-sm text-stone-500 hover:text-stone-900 transition">
                            {{ $category->name }}
                        </a>
                    @endforeach
                </div>
            </div>
            <div class="h-px bg-stone-100 mx-6"></div>
        </nav>
    @endif

    {{-- Sections --}}
    <div class="px-6">
        @forelse ($restaurant->categories as $category)
            <section id="category-{{ $category->id }}" class="pt-12 pb-4 reveal-stagger">
                <h2 class="reveal font-display text-3xl font-bold text-stone-900 tracking-tight mb-8" style="--i:0">{{ $category->name }}</h2>

                <div class="space-y-8">
                    @foreach ($category->menuItems as $itemIndex => $item)
                        <article @class(['item-card grid grid-cols-[auto_1fr] gap-5 items-start reveal', 'opacity-40' => ! $item->is_available]) style="--i:{{ $itemIndex + 1 }}">
                            @if ($item->image)
                                <div class="item-photo h-20 w-20 rounded-2xl overflow-hidden bg-stone-100 shrink-0 {{ ! $item->is_available ? 'grayscale' : '' }}">
                                    <img src="{{ Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" loading="lazy" class="w-full h-full object-cover" />
                                </div>
                            @else
                                <div class="h-20 w-20 rounded-2xl bg-stone-100 shrink-0"></div>
                            @endif

                            <div class="min-w-0">
                                <div class="flex items-start justify-between gap-3">
                                    <h3 class="font-semibold text-stone-900 leading-tight {{ ! $item->is_available ? 'line-through' : '' }}">
                                        {{ $item->name }}
                                        @if ($item->is_featured && $item->is_available)
                                            <span class="inline-block align-middle ml-1 h-1.5 w-1.5 rounded-full bg-stone-900" title="Featured"></span>
                                        @endif
                                    </h3>
                                    <span class="font-semibold text-stone-900 tabular-nums shrink-0">Rs. {{ number_format((float) $item->price, 0) }}</span>
                                </div>

                                @if ($item->description)
                                    <p class="text-sm text-stone-500 mt-1.5 leading-relaxed">{{ $item->description }}</p>
                                @endif

                                @unless ($item->is_available)
                                    <div class="mt-2 text-xs text-stone-500 font-medium">Not available today</div>
                                @endunless
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @empty
            <section class="py-16 text-center reveal">
                <p class="text-stone-500">Menu coming soon.</p>
            </section>
        @endforelse
    </div>

    {{-- Reviews --}}
    <section id="reviews" class="mt-16 px-6 reveal">
        <h2 class="font-display text-3xl font-bold text-stone-900 tracking-tight mb-8">Reviews</h2>

        <livewire:reviews.feed :restaurant="$restaurant" theme="minimal" />

        <div class="mt-12">
            <livewire:reviews.form :restaurant="$restaurant" theme="minimal" />
        </div>
    </section>

    <footer class="mt-16 px-6">
        <p class="text-xs text-stone-300">Powered by {{ config('app.name') }}</p>
    </footer>
</div>

{{-- Floating CTAs --}}
@if ($restaurant->phone || $waUrl)
    <div class="fixed bottom-0 inset-x-0 z-30 px-4 pb-5 pt-8 bg-gradient-to-t from-white via-white/95 to-transparent pointer-events-none">
        <div class="max-w-xl mx-auto flex items-center gap-2 pointer-events-auto">
            @if ($restaurant->phone)
                <a href="tel:{{ $restaurant->phone }}" class="h-12 w-12 rounded-full bg-white ring-1 ring-stone-200 grid place-items-center shadow-sm" aria-label="Call">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#0a0a0a" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.12.88.33 1.74.63 2.56a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.52-1.21a2 2 0 0 1 2.11-.45c.82.3 1.68.51 2.56.63A2 2 0 0 1 22 16.92z"/></svg>
                </a>
            @endif
            @if ($waUrl)
                <a href="{{ $waUrl }}" class="flex-1 h-12 rounded-full bg-stone-900 hover:bg-black text-white font-semibold flex items-center justify-center gap-2 shadow-lg">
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
                if (hc && y < hero.offsetHeight) hc.style.setProperty('--parallax', (y * 0.25) + 'px');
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

    const revealIO = new IntersectionObserver((entries) => {
        entries.forEach(e => {
            if (e.isIntersecting) { e.target.classList.add('is-visible'); revealIO.unobserve(e.target); }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
    document.querySelectorAll('.reveal').forEach(el => revealIO.observe(el));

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

    const counters = document.querySelectorAll('[data-counter]');
    if (counters.length && !reduced) {
        const cio = new IntersectionObserver((entries) => {
            entries.forEach(e => {
                if (!e.isIntersecting) return;
                const el = e.target, target = parseFloat(el.dataset.counter), dp = parseInt(el.dataset.decimals || '0', 10);
                const start = performance.now();
                (function tick(now) {
                    const t = Math.min((now - start) / 900, 1);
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
