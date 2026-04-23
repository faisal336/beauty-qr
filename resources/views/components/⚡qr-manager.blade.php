<?php

use App\Models\QrCode;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;

new class extends Component
{
    public bool $showCreateModal = false;

    #[Validate('required|string|max:60')]
    public string $label = '';

    #[Computed]
    public function restaurant()
    {
        return auth()->user()->restaurant;
    }

    #[Computed]
    public function qrCodes()
    {
        return $this->restaurant->qrCodes()->orderByDesc('is_active')->orderBy('id')->get();
    }

    public function openCreate(): void
    {
        $this->label = 'Table ' . ($this->qrCodes->count() + 1);
        $this->showCreateModal = true;
    }

    public function create(): void
    {
        $this->validate();

        $this->restaurant->qrCodes()->create([
            'label'     => $this->label,
            'is_active' => true,
        ]);

        $this->label = '';
        $this->showCreateModal = false;
        unset($this->qrCodes);

        session()->flash('status', 'QR code created.');
    }

    public function toggleActive(int $id): void
    {
        $qr = $this->restaurant->qrCodes()->findOrFail($id);
        $qr->update(['is_active' => ! $qr->is_active]);
        unset($this->qrCodes);
    }

    public function delete(int $id): void
    {
        $qr = $this->restaurant->qrCodes()->findOrFail($id);
        $qr->delete();
        unset($this->qrCodes);
        session()->flash('status', 'QR code deleted.');
    }
};
?>

<div class="max-w-6xl mx-auto p-8">

    <div class="flex items-end justify-between mb-8">
        <div>
            <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Dashboard</div>
            <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">QR codes</h1>
            <p class="text-stone-600 mt-1">Generate scannable codes for tables, entrance, takeaway counter — each tracks its own scans.</p>
        </div>
        <button type="button" wire:click="openCreate" class="h-11 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm flex items-center gap-2 shadow-sm">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
            New QR code
        </button>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 text-emerald-800 px-4 py-3 text-sm ring-1 ring-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    @if ($this->qrCodes->isEmpty())
        <div class="bg-white rounded-2xl p-10 ring-1 ring-stone-200 shadow-card text-center">
            <div class="mx-auto h-14 w-14 rounded-xl bg-brand-100 text-brand-700 grid place-items-center mb-4">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><path d="M14 14h3v3h-3zM20 14v7M14 20h4"/></svg>
            </div>
            <h2 class="font-display text-xl font-bold">Create your first QR code</h2>
            <p class="text-stone-600 mt-2 max-w-md mx-auto">Print it, put it on a table, and customers scanning it land straight on your menu.</p>
            <button type="button" wire:click="openCreate" class="mt-5 h-11 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold inline-flex items-center gap-2">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                New QR code
            </button>
        </div>
    @else
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @foreach ($this->qrCodes as $qr)
                <article wire:key="qr-{{ $qr->id }}" class="bg-white rounded-2xl ring-1 ring-stone-200 shadow-card overflow-hidden hover:shadow-pop transition flex flex-col">
                    <div class="aspect-square bg-stone-50 border-b border-stone-200 p-6 grid place-items-center">
                        <img src="{{ route('dashboard.qr.preview', $qr) }}" alt="QR for {{ $qr->label }}" class="w-full h-full object-contain {{ ! $qr->is_active ? 'opacity-40 grayscale' : '' }}" />
                    </div>

                    <div class="p-5 flex-1 flex flex-col">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <h3 class="font-display font-semibold text-lg truncate">{{ $qr->label }}</h3>
                                <p class="text-xs text-stone-500 mt-0.5 font-mono truncate">{{ $qr->slug }}</p>
                            </div>
                            @if (! $qr->is_active)
                                <span class="text-[10px] font-semibold tracking-wider uppercase bg-stone-100 text-stone-600 px-2 py-0.5 rounded-full shrink-0">Paused</span>
                            @endif
                        </div>

                        <div class="mt-3 flex items-center gap-4 text-sm">
                            <div>
                                <div class="text-xs text-stone-500">Scans</div>
                                <div class="font-display font-bold text-lg">{{ number_format($qr->scan_count) }}</div>
                            </div>
                            <div class="flex-1"></div>
                            <button type="button" wire:click="toggleActive({{ $qr->id }})" class="text-xs font-semibold {{ $qr->is_active ? 'text-amber-700 hover:text-amber-800' : 'text-emerald-700 hover:text-emerald-800' }}">
                                {{ $qr->is_active ? 'Pause' : 'Activate' }}
                            </button>
                        </div>

                        <div class="mt-4 pt-4 border-t border-stone-100 grid grid-cols-2 gap-2">
                            <a href="{{ route('dashboard.qr.svg', $qr) }}" class="h-10 rounded-lg bg-stone-900 hover:bg-stone-800 text-white text-xs font-semibold flex items-center justify-center gap-1.5">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                                SVG
                            </a>
                            <a href="{{ route('dashboard.qr.pdf', $qr) }}" class="h-10 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-xs font-semibold flex items-center justify-center gap-1.5">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                PDF
                            </a>
                        </div>

                        <button type="button" wire:click="delete({{ $qr->id }})" wire:confirm="Delete this QR code permanently? Any printed copies will stop working." class="mt-2 h-9 text-xs text-rose-600 hover:text-rose-700 font-medium">
                            Delete
                        </button>
                    </div>
                </article>
            @endforeach
        </div>
    @endif

    {{-- Create modal --}}
    @if ($showCreateModal)
        <div class="fixed inset-0 z-50 bg-stone-900/50 grid place-items-center p-4" wire:click.self="$set('showCreateModal', false)">
            <div class="bg-white rounded-2xl shadow-pop w-full max-w-md p-6">
                <h3 class="font-display text-xl font-bold">New QR code</h3>
                <p class="text-sm text-stone-600 mt-1">Give it a label so you can tell them apart in analytics.</p>

                <form wire:submit="create" class="mt-5 space-y-4">
                    <div>
                        <label for="label" class="block text-sm font-medium text-stone-700 mb-1.5">Label</label>
                        <input id="label" type="text" wire:model="label" autofocus class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="e.g. Table 1, Main entrance, Takeaway counter" />
                        @error('label') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCreateModal', false)" class="h-10 px-4 text-sm font-medium text-stone-600 hover:text-stone-900">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold">Create</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
