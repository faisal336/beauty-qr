<x-dashboard-layout :title="$title" eyebrow="Dashboard" :nav="$nav">
    <div class="max-w-4xl mx-auto p-8">
        <div class="bg-white rounded-2xl p-10 ring-1 ring-stone-200 shadow-card text-center">
            <div class="mx-auto h-12 w-12 rounded-xl bg-brand-100 text-brand-700 grid place-items-center mb-4">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"/></svg>
            </div>
            <h2 class="font-display text-2xl font-bold text-stone-900">{{ $title }}</h2>
            <p class="mt-2 text-stone-600 max-w-md mx-auto">
                This section is coming in the next build phase. The foundation, schema and design system are all wired up — ready to fill in.
            </p>
            <a href="{{ route('dashboard') }}" class="mt-6 inline-flex items-center gap-2 text-brand-700 font-semibold hover:text-brand-800">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                Back to overview
            </a>
        </div>
    </div>
</x-dashboard-layout>
