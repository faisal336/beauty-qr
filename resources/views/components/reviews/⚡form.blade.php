<?php

use App\Models\Restaurant;
use App\Models\Review;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public Restaurant $restaurant;
    public string $theme = 'modern';

    #[Validate('required|integer|min:1|max:5')]
    public int $rating = 0;

    #[Validate('nullable|string|max:60')]
    public ?string $customerName = null;

    #[Validate('nullable|string|min:3|max:1000')]
    public ?string $comment = null;

    /** Honeypot — must stay empty. Bots fill all fields. */
    public string $website = '';

    public bool $submitted = false;
    public ?string $error = null;

    public function submit(): void
    {
        $this->error = null;

        // Honeypot check — silently "succeed" for bots
        if ($this->website !== '') {
            $this->submitted = true;
            return;
        }

        $this->validate();

        // IP rate-limit: 1 review per IP per restaurant per hour
        $recent = Review::where('restaurant_id', $this->restaurant->id)
            ->where('ip', request()->ip())
            ->where('created_at', '>=', now()->subHour())
            ->exists();

        if ($recent) {
            $this->error = "You've already left a review recently. Thanks — come back tomorrow to leave another.";
            return;
        }

        Review::create([
            'restaurant_id' => $this->restaurant->id,
            'customer_name' => $this->customerName,
            'rating'        => $this->rating,
            'comment'       => $this->comment,
            'ip'            => request()->ip(),
            'is_approved'   => true,
        ]);

        $this->submitted = true;
        $this->dispatch('review-submitted');
    }
};
?>

@php
    $styles = match ($theme) {
        'classic' => [
            'heading'   => 'font-serif text-2xl font-bold text-amber-950 text-center',
            'subtitle'  => 'font-serif italic text-amber-900/70 text-center mt-2',
            'card'      => 'bg-amber-50/50 ring-1 ring-amber-200/60 rounded-xl p-6',
            'label'     => 'block text-xs uppercase tracking-widest text-amber-900/60 font-semibold mb-1.5',
            'input'     => 'block w-full h-11 rounded-lg border-amber-200 bg-white focus:border-amber-500 focus:ring-amber-500 text-sm font-serif',
            'textarea'  => 'block w-full rounded-lg border-amber-200 bg-white focus:border-amber-500 focus:ring-amber-500 text-sm font-serif',
            'button'    => 'h-11 px-6 rounded-lg bg-amber-900 hover:bg-amber-950 text-amber-50 font-serif font-semibold text-sm',
            'star_on'   => 'text-amber-600',
            'star_off'  => 'text-amber-200',
            'error'     => 'text-rose-700 text-sm',
            'success'   => 'bg-amber-50 ring-1 ring-amber-200 text-amber-900 font-serif',
        ],
        'minimal' => [
            'heading'   => 'font-display text-2xl font-bold text-stone-900',
            'subtitle'  => 'text-stone-500 mt-1 text-sm',
            'card'      => '',
            'label'     => 'block text-sm font-medium text-stone-700 mb-1.5',
            'input'     => 'block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-stone-900 focus:ring-stone-900 text-sm',
            'textarea'  => 'block w-full rounded-lg border-stone-300 bg-white focus:border-stone-900 focus:ring-stone-900 text-sm',
            'button'    => 'h-11 px-6 rounded-lg bg-stone-900 hover:bg-black text-white font-semibold text-sm',
            'star_on'   => 'text-stone-900',
            'star_off'  => 'text-stone-300',
            'error'     => 'text-rose-600 text-sm',
            'success'   => 'bg-stone-100 text-stone-900',
        ],
        default => [ /* modern — dark */
            'heading'   => 'font-display text-2xl font-bold text-white',
            'subtitle'  => 'text-white/60 mt-1 text-sm',
            'card'      => 'bg-white/[0.03] ring-1 ring-white/10 rounded-2xl p-6',
            'label'     => 'block text-sm font-medium text-white/80 mb-1.5',
            'input'     => 'block w-full h-11 rounded-lg border-white/10 bg-white/[0.03] text-white placeholder-white/30 focus:border-brand-500 focus:ring-brand-500 text-sm',
            'textarea'  => 'block w-full rounded-lg border-white/10 bg-white/[0.03] text-white placeholder-white/30 focus:border-brand-500 focus:ring-brand-500 text-sm',
            'button'    => 'h-11 px-6 rounded-lg bg-gradient-to-r from-brand-500 to-brand-600 hover:from-brand-400 hover:to-brand-500 text-stone-950 font-bold text-sm',
            'star_on'   => 'text-brand-400',
            'star_off'  => 'text-white/15',
            'error'     => 'text-rose-400 text-sm',
            'success'   => 'bg-emerald-500/10 ring-1 ring-emerald-500/30 text-emerald-300',
        ],
    };
@endphp

<div>
    <div class="mb-4">
        <h3 class="{{ $styles['heading'] }}">How was your visit?</h3>
        <p class="{{ $styles['subtitle'] }}">Your feedback helps {{ $restaurant->name }} serve you better.</p>
    </div>

    @if ($submitted)
        <div class="{{ $styles['card'] }} {{ $styles['success'] }} text-center py-6">
            <svg class="mx-auto mb-2" width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            <p class="font-semibold">Thanks for your review!</p>
            <p class="text-sm opacity-80 mt-1">It's live on the menu.</p>
        </div>
    @else
        <form wire:submit="submit" class="{{ $styles['card'] }} space-y-5" autocomplete="off">
            {{-- honeypot (visually hidden, not display:none so bots interact) --}}
            <div aria-hidden="true" style="position:absolute;left:-9999px;top:-9999px;opacity:0;pointer-events:none;">
                <label>Website</label>
                <input type="text" tabindex="-1" wire:model="website" autocomplete="off" />
            </div>

            {{-- Star rating --}}
            <div x-data="{ hover: 0 }">
                <span class="{{ $styles['label'] }}">Your rating</span>
                <div class="flex items-center gap-1">
                    @for ($i = 1; $i <= 5; $i++)
                        <button type="button"
                                aria-label="{{ $i }} star{{ $i > 1 ? 's' : '' }}"
                                @mouseenter="hover = {{ $i }}"
                                @mouseleave="hover = 0"
                                @click="$wire.rating = {{ $i }}"
                                class="p-1 transition hover:scale-110 focus:outline-none">
                            <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor"
                                 :class="(hover || $wire.rating) >= {{ $i }} ? '{{ $styles['star_on'] }}' : '{{ $styles['star_off'] }}'">
                                <path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/>
                            </svg>
                        </button>
                    @endfor
                </div>
                @error('rating') <p class="{{ $styles['error'] }} mt-1.5">Please pick a rating.</p> @enderror
            </div>

            {{-- Name --}}
            <div>
                <label for="rev-name" class="{{ $styles['label'] }}">Your name <span class="text-stone-400 font-normal">(optional)</span></label>
                <input id="rev-name" type="text" wire:model="customerName" maxlength="60" class="{{ $styles['input'] }}" placeholder="Ali" />
                @error('customerName') <p class="{{ $styles['error'] }} mt-1.5">{{ $message }}</p> @enderror
            </div>

            {{-- Comment --}}
            <div>
                <label for="rev-comment" class="{{ $styles['label'] }}">Comment <span class="text-stone-400 font-normal">(optional)</span></label>
                <textarea id="rev-comment" wire:model="comment" rows="3" maxlength="1000" class="{{ $styles['textarea'] }}" placeholder="What did you enjoy?"></textarea>
                @error('comment') <p class="{{ $styles['error'] }} mt-1.5">{{ $message }}</p> @enderror
            </div>

            @if ($error)
                <p class="{{ $styles['error'] }}">{{ $error }}</p>
            @endif

            <div>
                <button type="submit" class="{{ $styles['button'] }} flex items-center gap-2"
                        wire:loading.attr="disabled" wire:target="submit">
                    <span wire:loading.remove wire:target="submit">Post review</span>
                    <span wire:loading wire:target="submit">Posting…</span>
                </button>
            </div>
        </form>
    @endif
</div>
