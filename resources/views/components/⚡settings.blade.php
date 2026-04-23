<?php

use App\Models\Plan;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    #[Validate('nullable|string|max:255|regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i')]
    public ?string $customDomain = null;

    public string $deleteConfirm = '';

    public function mount(): void
    {
        $this->customDomain = auth()->user()->restaurant?->custom_domain;
    }

    #[Computed]
    public function restaurant()
    {
        return auth()->user()->restaurant;
    }

    #[Computed]
    public function plans()
    {
        return Plan::where('is_active', true)->orderBy('sort_order')->get();
    }

    #[Computed]
    public function currentPlan(): ?Plan
    {
        return Plan::where('slug', $this->restaurant->plan_type)->first();
    }

    public function saveDomain(): void
    {
        $this->validate(['customDomain' => 'nullable|string|max:255|regex:/^[a-z0-9.-]+\.[a-z]{2,}$/i']);

        $this->restaurant->update(['custom_domain' => $this->customDomain ?: null]);
        session()->flash('status', 'Custom domain saved.');
    }

    public function deleteRestaurant(): void
    {
        if ($this->deleteConfirm !== $this->restaurant->name) {
            $this->addError('deleteConfirm', 'Type the restaurant name exactly to confirm.');
            return;
        }

        $this->restaurant->delete();
        $this->redirect(route('dashboard.profile'), navigate: false);
    }
};
?>

<div class="max-w-4xl mx-auto p-8 space-y-6">

    <div class="mb-4">
        <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Dashboard</div>
        <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">Settings</h1>
        <p class="text-stone-600 mt-1">Your subscription, public URL, and workspace controls.</p>
    </div>

    @if (session('status'))
        <div class="rounded-lg bg-emerald-50 text-emerald-800 px-4 py-3 text-sm ring-1 ring-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    {{-- Current plan --}}
    <div class="bg-gradient-to-br from-stone-900 to-stone-800 text-white rounded-2xl p-6 shadow-card">
        <div class="flex items-start justify-between gap-4">
            <div>
                <div class="text-xs font-semibold tracking-widest uppercase text-brand-300">Current plan</div>
                <div class="mt-1 flex items-baseline gap-2">
                    <span class="font-display text-3xl font-bold capitalize">{{ $this->currentPlan?->name ?? 'Free' }}</span>
                    @if ($this->restaurant->trial_ends_at?->isFuture())
                        <span class="text-[10px] font-semibold tracking-wider uppercase bg-brand-500/20 text-brand-300 px-2 py-0.5 rounded-full">Trial</span>
                    @endif
                </div>
                <div class="text-sm text-stone-400 mt-2">
                    @if ($this->restaurant->trial_ends_at?->isFuture())
                        Trial ends {{ $this->restaurant->trial_ends_at->format('j M Y') }} · {{ (int) now()->diffInDays($this->restaurant->trial_ends_at, false) }} days left
                    @else
                        Billed monthly · Rs. {{ number_format((float) ($this->currentPlan->price ?? 0), 0) }}
                    @endif
                </div>
            </div>
            <button type="button" class="h-10 px-4 rounded-lg bg-brand-500 hover:bg-brand-400 text-stone-950 text-sm font-semibold shrink-0">
                Upgrade plan
            </button>
        </div>
    </div>

    {{-- Available plans --}}
    <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6">
        <h2 class="font-display font-semibold">Plans</h2>
        <p class="text-sm text-stone-600 mt-1">Choose the tier that matches your growth.</p>

        <div class="mt-5 grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-3">
            @foreach ($this->plans as $plan)
                @php $isCurrent = $plan->slug === $this->restaurant->plan_type; @endphp
                <div @class([
                    'rounded-xl p-4 ring-1 transition',
                    'ring-2 ring-brand-500 bg-brand-50' => $isCurrent,
                    'ring-stone-200 hover:ring-stone-300' => ! $isCurrent,
                ])>
                    <div class="flex items-center justify-between">
                        <div class="font-display font-semibold">{{ $plan->name }}</div>
                        @if ($isCurrent)
                            <span class="text-[10px] font-semibold tracking-wider uppercase text-brand-700">Current</span>
                        @endif
                    </div>
                    <div class="mt-2 flex items-baseline gap-1">
                        <span class="font-display text-2xl font-bold">Rs. {{ number_format((float) $plan->price, 0) }}</span>
                        <span class="text-xs text-stone-500">/ mo</span>
                    </div>
                    <div class="mt-2 text-xs text-stone-500">
                        {{ $plan->max_items ? $plan->max_items . ' menu items' : 'Unlimited items' }}
                    </div>
                    <ul class="mt-3 space-y-1.5 text-xs text-stone-600">
                        @foreach ((array) $plan->features as $feature)
                            <li class="flex items-start gap-1.5">
                                <svg class="text-emerald-600 shrink-0 mt-0.5" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"/></svg>
                                {{ $feature }}
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Public menu URL --}}
    <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6" x-data="{ copied: false }">
        <h2 class="font-display font-semibold">Public menu URL</h2>
        <p class="text-sm text-stone-600 mt-1">This is where your QR codes send customers.</p>

        <div class="mt-4 flex items-center gap-2">
            <div class="flex-1 h-11 px-4 rounded-lg bg-stone-50 ring-1 ring-stone-200 flex items-center font-mono text-sm text-stone-700 truncate">
                {{ route('menu.show', $this->restaurant->slug) }}
            </div>
            <button type="button"
                    @click="navigator.clipboard.writeText('{{ route('menu.show', $this->restaurant->slug) }}'); copied = true; setTimeout(() => copied = false, 1500)"
                    class="h-11 px-4 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-sm font-semibold flex items-center gap-2">
                <template x-if="!copied">
                    <span class="flex items-center gap-2">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/></svg>
                        Copy
                    </span>
                </template>
                <template x-if="copied">
                    <span class="flex items-center gap-2 text-emerald-300">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="20 6 9 17 4 12"/></svg>
                        Copied
                    </span>
                </template>
            </button>
        </div>

        <form wire:submit="saveDomain" class="mt-6">
            <label for="domain" class="block text-sm font-medium text-stone-700 mb-1.5">
                Custom domain <span class="text-stone-400 font-normal">(Pro plan)</span>
            </label>
            <div class="flex items-center gap-2">
                <input id="domain" type="text" wire:model="customDomain"
                       placeholder="menu.lahorekarahihouse.com"
                       class="flex-1 h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm font-mono" />
                <button type="submit" class="h-11 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold">Save</button>
            </div>
            @error('customDomain') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
            <p class="mt-2 text-xs text-stone-500">Point your domain's A record to our IP and your menu will be accessible at that domain. (DNS setup guide coming soon.)</p>
        </form>
    </div>

    {{-- Account --}}
    <div class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card p-6">
        <h2 class="font-display font-semibold">Account</h2>
        <p class="text-sm text-stone-600 mt-1">Manage your login and password.</p>
        <a href="{{ route('profile.edit') }}" class="mt-4 inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white ring-1 ring-stone-300 hover:bg-stone-50 text-sm font-semibold">
            Edit account details
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 12h14M13 5l7 7-7 7"/></svg>
        </a>
    </div>

    {{-- Danger zone --}}
    <div class="bg-white rounded-2xl ring-1 ring-rose-200 shadow-card p-6">
        <h2 class="font-display font-semibold text-rose-700">Danger zone</h2>
        <p class="text-sm text-stone-600 mt-1">Deleting your restaurant removes every category, item, QR code, scan log and review. This cannot be undone.</p>

        <div class="mt-5" x-data="{ open: false }">
            <button type="button" @click="open = !open" class="h-10 px-4 rounded-lg ring-1 ring-rose-300 text-rose-700 hover:bg-rose-50 text-sm font-semibold">
                Delete restaurant…
            </button>

            <div x-show="open" x-cloak class="mt-4 p-4 bg-rose-50 ring-1 ring-rose-200 rounded-lg">
                <p class="text-sm text-stone-700">
                    Type <span class="font-mono font-semibold text-rose-700">{{ $this->restaurant->name }}</span> to confirm.
                </p>
                <form wire:submit="deleteRestaurant" class="mt-3 flex items-center gap-2">
                    <input type="text" wire:model="deleteConfirm" class="flex-1 h-10 rounded-lg border-rose-300 bg-white focus:border-rose-500 focus:ring-rose-500 text-sm font-mono" />
                    <button type="submit" class="h-10 px-4 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-sm font-semibold">
                        Delete permanently
                    </button>
                </form>
                @error('deleteConfirm') <p class="mt-2 text-sm text-rose-700">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>
</div>
