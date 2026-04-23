<?php

use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?int $restaurantId = null;

    #[Validate('required|string|max:255')]
    public string $name = '';

    #[Validate('nullable|string|max:32')]
    public ?string $phone = null;

    #[Validate('nullable|string|max:32')]
    public ?string $whatsapp = null;

    #[Validate('nullable|string|max:255')]
    public ?string $address = null;

    #[Validate('nullable|string|max:100')]
    public ?string $city = 'Lahore';

    #[Validate('nullable|string|max:1000')]
    public ?string $description = null;

    #[Validate('required|in:classic,modern,minimal')]
    public string $theme = 'modern';

    #[Validate('nullable|image|max:4096')]
    public $logoUpload = null;

    public ?string $existingLogo = null;

    public function mount(): void
    {
        $restaurant = auth()->user()->restaurant;

        if ($restaurant) {
            $this->restaurantId = $restaurant->id;
            $this->name         = $restaurant->name;
            $this->phone        = $restaurant->phone;
            $this->whatsapp     = $restaurant->whatsapp;
            $this->address      = $restaurant->address;
            $this->city         = $restaurant->city ?? 'Lahore';
            $this->description  = $restaurant->description;
            $this->theme        = $restaurant->theme ?: 'modern';
            $this->existingLogo = $restaurant->logo;
        }
    }

    public function save(): void
    {
        $this->validate();

        $data = [
            'name'        => $this->name,
            'phone'       => $this->phone,
            'whatsapp'    => $this->whatsapp ?: $this->phone,
            'address'     => $this->address,
            'city'        => $this->city,
            'description' => $this->description,
            'theme'       => $this->theme,
        ];

        if ($this->logoUpload) {
            $data['logo'] = $this->processLogo();
        }

        $restaurant = auth()->user()->restaurant;

        if (! $restaurant) {
            $data['user_id']       = auth()->id();
            $data['plan_type']     = 'free';
            $data['trial_ends_at'] = now()->addDays(30);
            $data['is_active']     = true;
            $restaurant = Restaurant::create($data);
            $this->restaurantId = $restaurant->id;

            // Give the new restaurant a default QR code
            $restaurant->qrCodes()->create([
                'label'     => 'Main menu',
                'is_active' => true,
            ]);
        } else {
            $restaurant->update($data);
        }

        $this->existingLogo = $restaurant->logo;
        $this->logoUpload = null;

        $this->dispatch('profile-saved');

        session()->flash('status', 'Profile saved.');
    }

    protected function processLogo(): string
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->read($this->logoUpload->getRealPath());
        $image->cover(200, 200);

        $filename = 'logos/' . uniqid('logo_', true) . '.jpg';
        Storage::disk('public')->put($filename, (string) $image->toJpeg(85));

        if ($this->existingLogo && Storage::disk('public')->exists($this->existingLogo)) {
            Storage::disk('public')->delete($this->existingLogo);
        }

        return $filename;
    }

    public function removeLogo(): void
    {
        $restaurant = auth()->user()->restaurant;
        if ($restaurant && $restaurant->logo) {
            if (Storage::disk('public')->exists($restaurant->logo)) {
                Storage::disk('public')->delete($restaurant->logo);
            }
            $restaurant->update(['logo' => null]);
            $this->existingLogo = null;
            session()->flash('status', 'Logo removed.');
        }
    }
};
?>

<div class="max-w-4xl mx-auto p-8">

    <div class="mb-8">
        <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Owner settings</div>
        <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">
            {{ $restaurantId ? 'Restaurant profile' : 'Set up your restaurant' }}
        </h1>
        <p class="text-stone-600 mt-1">
            @if($restaurantId)
                Update what customers see at the top of your menu.
            @else
                Just a few details to get your QR menu online.
            @endif
        </p>
    </div>

    @if (session('status'))
        <div class="mb-6 rounded-lg bg-emerald-50 text-emerald-800 px-4 py-3 text-sm ring-1 ring-emerald-200">
            {{ session('status') }}
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Logo card --}}
        <div class="bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card">
            <h2 class="font-display font-semibold text-lg">Logo</h2>
            <p class="text-sm text-stone-600 mt-1">Square image, at least 200×200. Shown at the top of your public menu.</p>

            <div class="mt-5 flex items-center gap-6">
                <div class="relative h-24 w-24 rounded-xl overflow-hidden ring-1 ring-stone-200 bg-stone-100 grid place-items-center">
                    @if ($logoUpload)
                        <img src="{{ $logoUpload->temporaryUrl() }}" alt="Logo preview" class="w-full h-full object-cover" />
                    @elseif ($existingLogo)
                        <img src="{{ Storage::disk('public')->url($existingLogo) }}" alt="Current logo" class="w-full h-full object-cover" />
                    @else
                        <div class="text-stone-400 text-xs text-center px-2">No logo yet</div>
                    @endif
                </div>

                <div class="flex flex-col gap-2">
                    <label class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white ring-1 ring-stone-300 text-sm font-semibold cursor-pointer hover:bg-stone-50">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                        Upload logo
                        <input type="file" wire:model="logoUpload" accept="image/*" class="hidden" />
                    </label>

                    @if ($existingLogo && ! $logoUpload)
                        <button type="button" wire:click="removeLogo" class="text-sm text-rose-600 hover:text-rose-700 font-medium text-left">Remove logo</button>
                    @endif

                    <div wire:loading wire:target="logoUpload" class="text-xs text-stone-500">Uploading…</div>
                    @error('logoUpload') <p class="text-xs text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Identity card --}}
        <div class="bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card">
            <h2 class="font-display font-semibold text-lg">Identity</h2>
            <p class="text-sm text-stone-600 mt-1">What customers see.</p>

            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div class="md:col-span-2">
                    <label for="name" class="block text-sm font-medium text-stone-700 mb-1.5">Restaurant name <span class="text-rose-600">*</span></label>
                    <input id="name" type="text" wire:model.blur="name" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="e.g. Lahore Karahi House" />
                    @error('name') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="description" class="block text-sm font-medium text-stone-700 mb-1.5">Short description</label>
                    <textarea id="description" wire:model.blur="description" rows="3" class="block w-full rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="One or two lines that describe your food."></textarea>
                    @error('description') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Contact card --}}
        <div class="bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card">
            <h2 class="font-display font-semibold text-lg">Contact & location</h2>
            <p class="text-sm text-stone-600 mt-1">Used for the WhatsApp and call buttons on your public menu.</p>

            <div class="mt-5 grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label for="phone" class="block text-sm font-medium text-stone-700 mb-1.5">Phone</label>
                    <input id="phone" type="tel" wire:model.blur="phone" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="+92 300 1234567" />
                    @error('phone') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="whatsapp" class="block text-sm font-medium text-stone-700 mb-1.5">WhatsApp <span class="text-stone-400">(defaults to phone)</span></label>
                    <input id="whatsapp" type="tel" wire:model.blur="whatsapp" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="+92 300 1234567" />
                    @error('whatsapp') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div class="md:col-span-2">
                    <label for="address" class="block text-sm font-medium text-stone-700 mb-1.5">Address</label>
                    <input id="address" type="text" wire:model.blur="address" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="Main Boulevard, Gulberg III" />
                    @error('address') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="city" class="block text-sm font-medium text-stone-700 mb-1.5">City</label>
                    <input id="city" type="text" wire:model.blur="city" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="Lahore" />
                    @error('city') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                </div>
            </div>
        </div>

        {{-- Theme card --}}
        <div class="bg-white rounded-2xl p-6 ring-1 ring-stone-200 shadow-card">
            <h2 class="font-display font-semibold text-lg">Menu theme</h2>
            <p class="text-sm text-stone-600 mt-1">How your public menu page looks when customers scan.</p>

            <div class="mt-5 grid grid-cols-1 sm:grid-cols-3 gap-3">
                @foreach (['classic' => ['Classic', 'Traditional white, serif'], 'modern' => ['Modern', 'Dark header, rounded cards'], 'minimal' => ['Minimal', 'Ultra clean, lots of space']] as $value => $meta)
                    <label class="cursor-pointer">
                        <input type="radio" wire:model.live="theme" value="{{ $value }}" class="peer sr-only" />
                        <div class="rounded-xl ring-1 ring-stone-200 p-4 peer-checked:ring-2 peer-checked:ring-brand-500 peer-checked:bg-brand-50 transition">
                            <div class="flex items-center gap-2">
                                <div class="h-4 w-4 rounded-full ring-2 ring-stone-300 peer-checked:ring-brand-500 relative
                                    {{ $theme === $value ? 'bg-brand-600 ring-brand-500' : '' }}">
                                    @if($theme === $value)
                                        <span class="absolute inset-1 rounded-full bg-white"></span>
                                    @endif
                                </div>
                                <div class="font-medium text-stone-900">{{ $meta[0] }}</div>
                            </div>
                            <div class="text-xs text-stone-500 mt-2">{{ $meta[1] }}</div>
                        </div>
                    </label>
                @endforeach
            </div>
        </div>

        {{-- Actions --}}
        <div class="flex items-center justify-between sticky bottom-0 bg-stone-100 py-4">
            <a href="{{ route('dashboard') }}" class="text-sm text-stone-600 hover:text-stone-900 font-medium">Cancel</a>
            <button type="submit" class="h-11 px-6 rounded-lg bg-brand-600 hover:bg-brand-700 text-white font-semibold text-sm shadow-sm flex items-center gap-2"
                    wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $restaurantId ? 'Save changes' : 'Create restaurant' }}</span>
                <span wire:loading wire:target="save">Saving…</span>
            </button>
        </div>
    </form>
</div>
