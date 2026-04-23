<?php

use App\Models\Review;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    #[Url(as: 'filter')]
    public string $filter = 'all'; // all | approved | hidden

    #[Computed]
    public function restaurant()
    {
        return auth()->user()->restaurant;
    }

    #[Computed]
    public function reviews()
    {
        $q = Review::where('restaurant_id', $this->restaurant->id)->latest();

        if ($this->filter === 'approved') $q->where('is_approved', true);
        if ($this->filter === 'hidden')   $q->where('is_approved', false);

        return $q->paginate(10);
    }

    #[Computed]
    public function stats(): array
    {
        $base = Review::where('restaurant_id', $this->restaurant->id);
        return [
            'total'    => (clone $base)->count(),
            'approved' => (clone $base)->where('is_approved', true)->count(),
            'hidden'   => (clone $base)->where('is_approved', false)->count(),
            'avg'      => round((float) (clone $base)->where('is_approved', true)->avg('rating'), 1),
        ];
    }

    public function setFilter(string $filter): void
    {
        $this->filter = $filter;
        $this->resetPage();
    }

    public function approve(int $id): void
    {
        $review = Review::where('restaurant_id', $this->restaurant->id)->findOrFail($id);
        $review->update(['is_approved' => true]);
        unset($this->stats);
    }

    public function hide(int $id): void
    {
        $review = Review::where('restaurant_id', $this->restaurant->id)->findOrFail($id);
        $review->update(['is_approved' => false]);
        unset($this->stats);
    }

    public function delete(int $id): void
    {
        $review = Review::where('restaurant_id', $this->restaurant->id)->findOrFail($id);
        $review->delete();
        unset($this->stats);
    }
};
?>

<div class="max-w-5xl mx-auto p-8">

    <div class="mb-8">
        <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Dashboard</div>
        <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">Reviews</h1>
        <p class="text-stone-600 mt-1">Moderate customer feedback. Hidden reviews don't show on your menu but stay recorded here.</p>
    </div>

    {{-- Stats --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Avg rating</div>
            <div class="mt-2 flex items-baseline gap-1">
                <span class="font-display text-3xl font-bold">{{ $this->stats['avg'] ?: '—' }}</span>
                @if ($this->stats['avg'])
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" class="text-brand-500"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                @endif
            </div>
        </div>
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Approved</div>
            <div class="mt-2 font-display text-3xl font-bold">{{ $this->stats['approved'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Hidden</div>
            <div class="mt-2 font-display text-3xl font-bold">{{ $this->stats['hidden'] }}</div>
        </div>
        <div class="bg-white rounded-2xl p-5 ring-1 ring-stone-200 shadow-card">
            <div class="text-xs font-medium text-stone-500">Total</div>
            <div class="mt-2 font-display text-3xl font-bold">{{ $this->stats['total'] }}</div>
        </div>
    </div>

    {{-- Filters --}}
    <div class="flex items-center gap-1 bg-stone-100 rounded-lg p-1 w-fit mb-4 text-sm font-medium">
        @foreach ([
            'all'      => 'All',
            'approved' => 'Approved',
            'hidden'   => 'Hidden',
        ] as $key => $label)
            <button type="button" wire:click="setFilter('{{ $key }}')"
                    @class([
                        'px-4 py-1.5 rounded-md transition',
                        'bg-white shadow-sm text-stone-900' => $filter === $key,
                        'text-stone-500 hover:text-stone-900' => $filter !== $key,
                    ])>{{ $label }}</button>
        @endforeach
    </div>

    {{-- List --}}
    @if ($this->reviews->isEmpty())
        <div class="bg-white rounded-2xl p-10 ring-1 ring-stone-200 shadow-card text-center">
            <div class="mx-auto h-12 w-12 rounded-xl bg-brand-100 text-brand-700 grid place-items-center mb-4">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
            </div>
            <h2 class="font-display text-xl font-bold">No reviews yet</h2>
            <p class="mt-2 text-stone-600 max-w-md mx-auto">Share your menu URL or print your QR code — reviews will start landing here.</p>
        </div>
    @else
        <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card divide-y divide-stone-100">
            @foreach ($this->reviews as $review)
                <article class="p-5 flex gap-4" wire:key="review-{{ $review->id }}">
                    <div class="h-10 w-10 rounded-full bg-gradient-to-br from-brand-200 to-brand-500 grid place-items-center text-stone-950 font-semibold text-sm shrink-0">
                        {{ \Illuminate\Support\Str::of($review->customer_name ?: '?')->split('/\s+/')->take(2)->map(fn ($w) => mb_substr($w, 0, 1))->implode('') }}
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="font-semibold text-stone-900">{{ $review->customer_name ?: 'Anonymous' }}</span>
                                @if (! $review->is_approved)
                                    <span class="text-[10px] font-semibold tracking-wider uppercase bg-stone-100 text-stone-600 px-2 py-0.5 rounded-full">Hidden</span>
                                @endif
                            </div>
                            <div class="flex items-center gap-0.5 shrink-0">
                                @for ($i = 1; $i <= 5; $i++)
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor" class="{{ $review->rating >= $i ? 'text-brand-500' : 'text-stone-200' }}">
                                        <path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/>
                                    </svg>
                                @endfor
                            </div>
                        </div>
                        @if ($review->comment)
                            <p class="text-stone-700 text-sm mt-2 leading-relaxed">{{ $review->comment }}</p>
                        @endif
                        <div class="mt-3 flex items-center justify-between">
                            <span class="text-xs text-stone-500">{{ $review->created_at->format('j M Y · g:i A') }}</span>
                            <div class="flex items-center gap-1">
                                @if ($review->is_approved)
                                    <button type="button" wire:click="hide({{ $review->id }})" class="h-7 px-2.5 rounded text-xs font-medium text-stone-600 hover:bg-stone-100">Hide</button>
                                @else
                                    <button type="button" wire:click="approve({{ $review->id }})" class="h-7 px-2.5 rounded text-xs font-medium text-emerald-700 hover:bg-emerald-50">Approve</button>
                                @endif
                                <button type="button" wire:click="delete({{ $review->id }})" wire:confirm="Delete this review permanently?" class="h-7 px-2.5 rounded text-xs font-medium text-rose-600 hover:bg-rose-50">Delete</button>
                            </div>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-4">
            {{ $this->reviews->links() }}
        </div>
    @endif
</div>
