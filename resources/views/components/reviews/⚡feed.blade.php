<?php

use App\Models\Restaurant;
use App\Models\Review;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

new class extends Component
{
    public Restaurant $restaurant;
    public string $theme = 'modern';
    public int $limit = 5;

    #[Computed]
    public function reviews()
    {
        return Review::where('restaurant_id', $this->restaurant->id)
            ->where('is_approved', true)
            ->latest()
            ->limit($this->limit)
            ->get();
    }

    #[Computed]
    public function stats(): array
    {
        $q = Review::where('restaurant_id', $this->restaurant->id)->where('is_approved', true);
        return [
            'count' => $q->count(),
            'avg'   => round((float) $q->avg('rating'), 1),
        ];
    }

    public function showMore(): void
    {
        $this->limit += 5;
        unset($this->reviews);
    }

    #[On('review-submitted')]
    public function refreshFeed(): void
    {
        unset($this->reviews, $this->stats);
    }
};
?>

@php
    $styles = match ($theme) {
        'classic' => [
            'card'       => 'bg-amber-50/30 ring-1 ring-amber-200/60 rounded-xl p-5',
            'name'       => 'font-serif font-semibold text-amber-950',
            'comment'    => 'font-serif italic text-amber-900/80 leading-relaxed',
            'meta'       => 'text-[11px] uppercase tracking-widest text-amber-900/50 font-semibold',
            'star_on'    => 'text-amber-600',
            'star_off'   => 'text-amber-200',
            'more_btn'   => 'font-serif text-sm text-amber-900 hover:text-amber-950 font-semibold',
            'empty'      => 'font-serif italic text-amber-900/60',
        ],
        'minimal' => [
            'card'       => 'border-b border-stone-100 pb-6',
            'name'       => 'font-semibold text-stone-900',
            'comment'    => 'text-stone-700 leading-relaxed',
            'meta'       => 'text-xs text-stone-400',
            'star_on'    => 'text-stone-900',
            'star_off'   => 'text-stone-200',
            'more_btn'   => 'text-sm text-stone-700 hover:text-stone-900 font-medium',
            'empty'      => 'text-stone-500',
        ],
        default => [ /* modern — dark */
            'card'       => 'bg-white/[0.03] ring-1 ring-white/10 rounded-2xl p-5',
            'name'       => 'font-semibold text-white',
            'comment'    => 'text-white/75 leading-relaxed',
            'meta'       => 'text-xs text-white/40',
            'star_on'    => 'text-brand-400',
            'star_off'   => 'text-white/15',
            'more_btn'   => 'text-sm text-brand-300 hover:text-brand-200 font-semibold',
            'empty'      => 'text-white/50',
        ],
    };

    $reviews = $this->reviews;
    $stats = $this->stats;
@endphp

<div class="space-y-4">
    @if ($reviews->isEmpty())
        <p class="{{ $styles['empty'] }} text-center py-6">No reviews yet. Be the first to share your visit.</p>
    @else
        @foreach ($reviews as $review)
            <article class="{{ $styles['card'] }}" wire:key="review-{{ $review->id }}">
                <div class="flex items-center justify-between">
                    <div class="{{ $styles['name'] }}">{{ $review->customer_name ?: 'Anonymous' }}</div>
                    <div class="flex items-center gap-0.5">
                        @for ($i = 1; $i <= 5; $i++)
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"
                                 class="{{ $review->rating >= $i ? $styles['star_on'] : $styles['star_off'] }}">
                                <path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/>
                            </svg>
                        @endfor
                    </div>
                </div>
                @if ($review->comment)
                    <p class="{{ $styles['comment'] }} mt-2">{{ $review->comment }}</p>
                @endif
                <div class="{{ $styles['meta'] }} mt-3">{{ $review->created_at->diffForHumans() }}</div>
            </article>
        @endforeach

        @if ($stats['count'] > $limit)
            <div class="text-center pt-2">
                <button type="button" wire:click="showMore" class="{{ $styles['more_btn'] }}">
                    Show more reviews
                </button>
            </div>
        @endif
    @endif
</div>
