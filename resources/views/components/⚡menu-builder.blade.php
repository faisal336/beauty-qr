<?php

use App\Models\Category;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Storage;
use Intervention\Image\ImageManager;
use Intervention\Image\Drivers\Gd\Driver;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Validate;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?int $selectedCategoryId = null;

    // Category modal
    public bool $showCategoryModal = false;
    public ?int $editingCategoryId = null;
    public string $categoryName = '';

    // Item modal
    public bool $showItemModal = false;
    public ?int $editingItemId = null;

    #[Validate('required|string|max:255')]
    public string $itemName = '';

    #[Validate('nullable|string|max:500')]
    public ?string $itemDescription = null;

    #[Validate('required|numeric|min:0|max:999999.99')]
    public $itemPrice = '';

    #[Validate('nullable|image|max:6144')]
    public $itemPhoto = null;

    public ?string $existingItemImage = null;

    public bool $itemIsFeatured = false;
    public bool $itemIsAvailable = true;

    public function mount(): void
    {
        $first = auth()->user()->restaurant->categories()->first();
        $this->selectedCategoryId = $first?->id;
    }

    #[Computed]
    public function restaurant()
    {
        return auth()->user()->restaurant;
    }

    #[Computed]
    public function categories()
    {
        return $this->restaurant->categories()->withCount('menuItems')->orderBy('sort_order')->get();
    }

    #[Computed]
    public function selectedCategory()
    {
        return $this->selectedCategoryId
            ? $this->restaurant->categories()->find($this->selectedCategoryId)
            : null;
    }

    #[Computed]
    public function items()
    {
        if (! $this->selectedCategoryId) return collect();
        return $this->selectedCategory?->menuItems()->orderBy('sort_order')->get() ?? collect();
    }

    // ---------- category ----------

    public function selectCategory(int $id): void
    {
        $this->selectedCategoryId = $id;
    }

    public function openNewCategory(): void
    {
        $this->editingCategoryId = null;
        $this->categoryName = '';
        $this->showCategoryModal = true;
    }

    public function openEditCategory(int $id): void
    {
        $category = $this->restaurant->categories()->findOrFail($id);
        $this->editingCategoryId = $category->id;
        $this->categoryName = $category->name;
        $this->showCategoryModal = true;
    }

    public function saveCategory(): void
    {
        $this->validate(['categoryName' => 'required|string|max:100']);

        if ($this->editingCategoryId) {
            $category = $this->restaurant->categories()->findOrFail($this->editingCategoryId);
            $category->update(['name' => $this->categoryName]);
        } else {
            $maxOrder = (int) $this->restaurant->categories()->max('sort_order');
            $category = $this->restaurant->categories()->create([
                'name'       => $this->categoryName,
                'sort_order' => $maxOrder + 1,
                'is_active'  => true,
            ]);
            $this->selectedCategoryId = $category->id;
        }

        $this->showCategoryModal = false;
        $this->categoryName = '';
        $this->editingCategoryId = null;
        unset($this->categories);
    }

    public function toggleCategoryVisibility(int $id): void
    {
        $category = $this->restaurant->categories()->findOrFail($id);
        $category->update(['is_active' => ! $category->is_active]);
        unset($this->categories);
    }

    public function deleteCategory(int $id): void
    {
        $category = $this->restaurant->categories()->findOrFail($id);
        $category->delete();

        if ($this->selectedCategoryId === $id) {
            $this->selectedCategoryId = $this->restaurant->categories()->orderBy('sort_order')->value('id');
        }
        unset($this->categories);
    }

    public function reorderCategories(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            Category::where('id', $id)
                ->where('restaurant_id', $this->restaurant->id)
                ->update(['sort_order' => $index]);
        }
        unset($this->categories);
    }

    // ---------- items ----------

    public function openNewItem(): void
    {
        if (! $this->selectedCategoryId) return;

        $this->resetItemForm();
        $this->showItemModal = true;
    }

    public function openEditItem(int $id): void
    {
        $item = MenuItem::where('category_id', $this->selectedCategoryId)->findOrFail($id);
        $this->editingItemId     = $item->id;
        $this->itemName          = $item->name;
        $this->itemDescription   = $item->description;
        $this->itemPrice         = (string) $item->price;
        $this->itemIsFeatured    = $item->is_featured;
        $this->itemIsAvailable   = $item->is_available;
        $this->existingItemImage = $item->image;
        $this->itemPhoto         = null;
        $this->showItemModal     = true;
    }

    public function saveItem(): void
    {
        $this->validate();

        $data = [
            'name'         => $this->itemName,
            'description'  => $this->itemDescription,
            'price'        => $this->itemPrice,
            'is_featured'  => $this->itemIsFeatured,
            'is_available' => $this->itemIsAvailable,
        ];

        if ($this->itemPhoto) {
            $data['image'] = $this->processItemPhoto();
        }

        if ($this->editingItemId) {
            $item = MenuItem::where('category_id', $this->selectedCategoryId)->findOrFail($this->editingItemId);
            $item->update($data);
        } else {
            $maxOrder = (int) MenuItem::where('category_id', $this->selectedCategoryId)->max('sort_order');
            $data['category_id'] = $this->selectedCategoryId;
            $data['sort_order']  = $maxOrder + 1;
            MenuItem::create($data);
        }

        $this->showItemModal = false;
        $this->resetItemForm();
        unset($this->items, $this->categories);
    }

    public function toggleItemAvailable(int $id): void
    {
        $item = MenuItem::whereHas('category', fn ($q) => $q->where('restaurant_id', $this->restaurant->id))
            ->findOrFail($id);
        $item->update(['is_available' => ! $item->is_available]);
        unset($this->items);
    }

    public function toggleItemFeatured(int $id): void
    {
        $item = MenuItem::whereHas('category', fn ($q) => $q->where('restaurant_id', $this->restaurant->id))
            ->findOrFail($id);
        $item->update(['is_featured' => ! $item->is_featured]);
        unset($this->items);
    }

    public function deleteItem(int $id): void
    {
        $item = MenuItem::whereHas('category', fn ($q) => $q->where('restaurant_id', $this->restaurant->id))
            ->findOrFail($id);

        if ($item->image && Storage::disk('public')->exists($item->image)) {
            Storage::disk('public')->delete($item->image);
        }
        $item->delete();
        unset($this->items, $this->categories);
    }

    public function reorderItems(array $orderedIds): void
    {
        foreach ($orderedIds as $index => $id) {
            MenuItem::where('id', $id)
                ->where('category_id', $this->selectedCategoryId)
                ->update(['sort_order' => $index]);
        }
        unset($this->items);
    }

    protected function resetItemForm(): void
    {
        $this->editingItemId     = null;
        $this->itemName          = '';
        $this->itemDescription   = null;
        $this->itemPrice         = '';
        $this->itemPhoto         = null;
        $this->existingItemImage = null;
        $this->itemIsFeatured    = false;
        $this->itemIsAvailable   = true;
        $this->resetErrorBag();
    }

    protected function processItemPhoto(): string
    {
        $manager = new ImageManager(new Driver());
        $image = $manager->read($this->itemPhoto->getRealPath());
        $image->scaleDown(800, 800);

        $filename = 'menu-items/' . uniqid('item_', true) . '.jpg';
        Storage::disk('public')->put($filename, (string) $image->toJpeg(82));

        if ($this->existingItemImage && Storage::disk('public')->exists($this->existingItemImage)) {
            Storage::disk('public')->delete($this->existingItemImage);
        }

        return $filename;
    }
};
?>

<div class="flex-1 flex overflow-hidden h-[calc(100vh-4rem)]" x-data>

    {{-- Categories panel --}}
    <aside class="w-80 bg-white border-r border-stone-200 flex flex-col shrink-0">
        <div class="px-5 py-4 border-b border-stone-200">
            <div class="flex items-center justify-between">
                <h2 class="font-display font-semibold">Categories</h2>
                <button wire:click="openNewCategory" type="button" class="text-xs font-semibold text-brand-700 hover:text-brand-800 flex items-center gap-1">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                    New
                </button>
            </div>
            <p class="text-xs text-stone-500 mt-1">Click to open · drag handle to reorder</p>
        </div>

        <div class="p-3 space-y-1.5 overflow-y-auto flex-1"
             x-data="{}"
             x-init="
                if (window.Sortable) {
                    new Sortable($el, {
                        handle: '.drag-handle',
                        animation: 150,
                        onEnd: () => {
                            const ids = Array.from($el.querySelectorAll('[data-id]')).map(el => el.dataset.id);
                            $wire.reorderCategories(ids);
                        }
                    });
                }
             ">
            @foreach ($this->categories as $category)
                @php $active = $selectedCategoryId === $category->id; @endphp
                <div data-id="{{ $category->id }}" wire:key="category-{{ $category->id }}"
                     @class([
                        'group flex items-center gap-2 p-3 rounded-xl border cursor-pointer',
                        'bg-brand-50 border-brand-300 text-brand-900' => $active,
                        'hover:bg-stone-50 border-transparent' => ! $active,
                     ])
                     wire:click="selectCategory({{ $category->id }})">
                    <button type="button" class="drag-handle text-stone-400 hover:text-stone-700 cursor-grab" wire:click.stop>
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="6" r="1.5"/><circle cx="5" cy="12" r="1.5"/><circle cx="5" cy="18" r="1.5"/><circle cx="12" cy="6" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="18" r="1.5"/></svg>
                    </button>
                    <div class="flex-1 min-w-0">
                        <div @class(['font-medium text-sm', 'line-through decoration-stone-300 text-stone-400' => ! $category->is_active])>{{ $category->name }}</div>
                        <div class="text-[11px] {{ $active ? 'text-brand-700/70' : 'text-stone-500' }}">
                            {{ $category->menu_items_count }} items · {{ $category->is_active ? 'visible' : 'hidden' }}
                        </div>
                    </div>
                    <div class="opacity-0 group-hover:opacity-100 transition flex items-center gap-0.5">
                        <button type="button" wire:click.stop="toggleCategoryVisibility({{ $category->id }})" class="h-7 w-7 rounded grid place-items-center hover:bg-stone-200 text-stone-500" title="Toggle visibility">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                @if($category->is_active)
                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                @else
                                    <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24M1 1l22 22"/>
                                @endif
                            </svg>
                        </button>
                        <button type="button" wire:click.stop="openEditCategory({{ $category->id }})" class="h-7 w-7 rounded grid place-items-center hover:bg-stone-200 text-stone-500" title="Rename">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <button type="button" wire:click.stop="deleteCategory({{ $category->id }})" wire:confirm="Delete this category and all its items?" class="h-7 w-7 rounded grid place-items-center hover:bg-rose-100 hover:text-rose-600 text-stone-500" title="Delete">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                        </button>
                    </div>
                </div>
            @endforeach

            <button type="button" wire:click="openNewCategory" class="mt-2 w-full border-2 border-dashed border-stone-200 hover:border-brand-300 hover:bg-brand-50 rounded-xl p-3 text-sm font-medium text-stone-500 hover:text-brand-700 flex items-center justify-center gap-2 transition">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                New category
            </button>
        </div>
    </aside>

    {{-- Items pane --}}
    <main class="flex-1 overflow-auto bg-stone-50">
        <div class="max-w-5xl mx-auto p-8">

            @if ($this->selectedCategory)
                <div class="flex items-end justify-between mb-6">
                    <div>
                        <div class="text-xs font-semibold tracking-widest text-brand-700 uppercase">Category</div>
                        <h1 class="font-display text-3xl font-bold text-stone-900 mt-1">{{ $this->selectedCategory->name }}</h1>
                        <p class="text-stone-600 mt-1">{{ $this->items->count() }} items · {{ $this->selectedCategory->is_active ? 'Visible on public menu' : 'Hidden from public menu' }}</p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" wire:click="openEditCategory({{ $this->selectedCategory->id }})" class="h-10 px-3 rounded-lg bg-white ring-1 ring-stone-200 hover:bg-stone-50 text-sm font-medium flex items-center gap-2">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            Rename
                        </button>
                        <button type="button" wire:click="openNewItem" class="h-10 px-4 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold flex items-center gap-2 shadow-sm">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                            Add item
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4"
                     x-data="{}"
                     x-init="
                        if (window.Sortable) {
                            new Sortable($el, {
                                handle: '.item-drag-handle',
                                animation: 150,
                                draggable: 'article',
                                onEnd: () => {
                                    const ids = Array.from($el.querySelectorAll('article[data-item-id]')).map(el => el.dataset.itemId);
                                    $wire.reorderItems(ids);
                                }
                            });
                        }
                     ">
                    @foreach ($this->items as $item)
                        <article wire:key="item-{{ $item->id }}"
                                 data-item-id="{{ $item->id }}"
                                 @class([
                                    'group rounded-2xl p-4 hover:shadow-pop transition',
                                    'bg-white ring-1 ring-stone-200 shadow-card' => $item->is_available,
                                    'bg-stone-100 ring-1 ring-stone-200' => ! $item->is_available,
                                 ])>
                            <div class="flex gap-4">
                                <button type="button" class="item-drag-handle text-stone-300 hover:text-stone-600 cursor-grab shrink-0 opacity-0 group-hover:opacity-100 transition self-start pt-1" title="Drag to reorder">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><circle cx="5" cy="6" r="1.5"/><circle cx="5" cy="12" r="1.5"/><circle cx="5" cy="18" r="1.5"/><circle cx="12" cy="6" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="12" cy="18" r="1.5"/></svg>
                                </button>
                                <div class="h-24 w-24 rounded-xl shrink-0 overflow-hidden bg-gradient-to-br from-brand-200 to-brand-700 {{ ! $item->is_available ? 'grayscale opacity-80' : '' }}">
                                    @if ($item->image)
                                        <img src="{{ Storage::disk('public')->url($item->image) }}" alt="{{ $item->name }}" class="w-full h-full object-cover" />
                                    @endif
                                </div>
                                <div class="flex-1 min-w-0">
                                    <div class="flex items-start justify-between gap-2">
                                        <h3 @class(['font-display font-semibold leading-tight', 'text-stone-600' => ! $item->is_available])>{{ $item->name }}</h3>
                                        @if($item->is_featured)
                                            <span class="text-[10px] font-semibold tracking-wider uppercase bg-brand-100 text-brand-700 px-2 py-0.5 rounded-full shrink-0">Featured</span>
                                        @endif
                                    </div>
                                    @if($item->description)
                                        <p class="text-sm text-stone-500 mt-1 line-clamp-2">{{ $item->description }}</p>
                                    @endif
                                    <div class="mt-2 font-display font-bold @if(! $item->is_available) text-stone-500 @endif">Rs. {{ number_format((float) $item->price, 0) }}</div>
                                </div>
                            </div>
                            <div class="mt-4 pt-3 border-t border-stone-100 flex items-center justify-between gap-2">
                                <div class="flex items-center gap-3 text-xs text-stone-600">
                                    <button type="button" wire:click="toggleItemAvailable({{ $item->id }})" class="inline-flex items-center gap-1.5">
                                        <span class="relative h-5 w-9 rounded-full transition {{ $item->is_available ? 'bg-emerald-500' : 'bg-stone-300' }}">
                                            <span class="absolute top-0.5 h-4 w-4 bg-white rounded-full shadow transition {{ $item->is_available ? 'left-[18px]' : 'left-0.5' }}"></span>
                                        </span>
                                        {{ $item->is_available ? 'In stock' : 'Out of stock' }}
                                    </button>
                                    <button type="button" wire:click="toggleItemFeatured({{ $item->id }})" class="inline-flex items-center gap-1 {{ $item->is_featured ? 'text-brand-700' : 'hover:text-stone-900' }}" title="Toggle featured">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="{{ $item->is_featured ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="2"><path d="M12 2l3 6.5 7 .9-5 4.9 1.3 7.1L12 17.8l-6.3 3.6L7 14.3 2 9.4l7-.9z"/></svg>
                                        Feature
                                    </button>
                                </div>
                                <div class="flex items-center gap-1">
                                    <button type="button" wire:click="openEditItem({{ $item->id }})" class="h-8 w-8 rounded grid place-items-center hover:bg-stone-100 text-stone-500" title="Edit">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.12 2.12 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <button type="button" wire:click="deleteItem({{ $item->id }})" wire:confirm="Delete this item?" class="h-8 w-8 rounded grid place-items-center hover:bg-rose-100 hover:text-rose-600 text-stone-500" title="Delete">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                    </button>
                                </div>
                            </div>
                        </article>
                    @endforeach

                    <button type="button" wire:click="openNewItem" class="col-span-1 lg:col-span-2 border-2 border-dashed border-stone-300 hover:border-brand-400 hover:bg-brand-50/40 rounded-2xl p-8 flex flex-col items-center justify-center gap-2 transition">
                        <div class="h-10 w-10 rounded-full bg-brand-100 grid place-items-center text-brand-700">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                        </div>
                        <div class="font-medium text-stone-700">Add a new item to {{ $this->selectedCategory->name }}</div>
                        <div class="text-xs text-stone-500">Upload photo, set name, description and price in PKR</div>
                    </button>
                </div>
            @else
                <div class="mt-20 text-center max-w-md mx-auto">
                    <div class="mx-auto h-14 w-14 rounded-xl bg-brand-100 text-brand-700 grid place-items-center mb-4">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20V3H6.5A2.5 2.5 0 0 0 4 5.5v14z"/><path d="M8 7h8M8 11h6"/></svg>
                    </div>
                    <h2 class="font-display text-xl font-bold">Start with a category</h2>
                    <p class="text-stone-600 mt-2">Group your items into sections like "BBQ", "Biryani" or "Drinks". Create one to begin.</p>
                    <button type="button" wire:click="openNewCategory" class="mt-5 h-11 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold inline-flex items-center gap-2">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><path d="M12 5v14M5 12h14"/></svg>
                        New category
                    </button>
                </div>
            @endif
        </div>
    </main>

    {{-- Category modal --}}
    @if($showCategoryModal)
        <div class="fixed inset-0 z-50 bg-stone-900/50 grid place-items-center p-4" wire:click.self="$set('showCategoryModal', false)">
            <div class="bg-white rounded-2xl shadow-pop w-full max-w-md p-6">
                <h3 class="font-display text-xl font-bold">{{ $editingCategoryId ? 'Rename category' : 'New category' }}</h3>
                <form wire:submit="saveCategory" class="mt-5 space-y-4">
                    <div>
                        <label for="cat-name" class="block text-sm font-medium text-stone-700 mb-1.5">Name</label>
                        <input id="cat-name" type="text" wire:model="categoryName" autofocus class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="e.g. BBQ, Karahi, Drinks" />
                        @error('categoryName') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" wire:click="$set('showCategoryModal', false)" class="h-10 px-4 text-sm font-medium text-stone-600 hover:text-stone-900">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold">
                            {{ $editingCategoryId ? 'Save' : 'Create' }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    {{-- Item modal --}}
    @if($showItemModal)
        <div class="fixed inset-0 z-50 bg-stone-900/50 grid place-items-center p-4" wire:click.self="$set('showItemModal', false)">
            <div class="bg-white rounded-2xl shadow-pop w-full max-w-xl">
                <div class="p-6 border-b border-stone-200">
                    <h3 class="font-display text-xl font-bold">{{ $editingItemId ? 'Edit item' : 'New item' }}</h3>
                    <p class="text-sm text-stone-600 mt-1">Adding to <span class="font-medium text-stone-900">{{ $this->selectedCategory?->name }}</span>.</p>
                </div>

                <form wire:submit="saveItem">
                    <div class="p-6 space-y-5 max-h-[65vh] overflow-y-auto">
                        {{-- Photo --}}
                        <div>
                            <label class="block text-sm font-medium text-stone-700 mb-2">Photo</label>
                            <div class="flex items-center gap-4">
                                <div class="h-24 w-24 rounded-xl overflow-hidden ring-1 ring-stone-200 bg-stone-100 grid place-items-center">
                                    @if($itemPhoto)
                                        <img src="{{ $itemPhoto->temporaryUrl() }}" class="w-full h-full object-cover" />
                                    @elseif($existingItemImage)
                                        <img src="{{ Storage::disk('public')->url($existingItemImage) }}" class="w-full h-full object-cover" />
                                    @else
                                        <div class="text-stone-400 text-xs text-center px-2">No photo</div>
                                    @endif
                                </div>
                                <label class="inline-flex items-center gap-2 h-10 px-4 rounded-lg bg-white ring-1 ring-stone-300 text-sm font-semibold cursor-pointer hover:bg-stone-50">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                    Upload photo
                                    <input type="file" wire:model="itemPhoto" accept="image/*" class="hidden" />
                                </label>
                                <div wire:loading wire:target="itemPhoto" class="text-xs text-stone-500">Uploading…</div>
                            </div>
                            @error('itemPhoto') <p class="mt-2 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Name --}}
                        <div>
                            <label for="item-name" class="block text-sm font-medium text-stone-700 mb-1.5">Name <span class="text-rose-600">*</span></label>
                            <input id="item-name" type="text" wire:model="itemName" class="block w-full h-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="e.g. Chicken Karahi" />
                            @error('itemName') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Description --}}
                        <div>
                            <label for="item-desc" class="block text-sm font-medium text-stone-700 mb-1.5">Description</label>
                            <textarea id="item-desc" wire:model="itemDescription" rows="3" class="block w-full rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="One line that describes this dish."></textarea>
                            @error('itemDescription') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Price --}}
                        <div>
                            <label for="item-price" class="block text-sm font-medium text-stone-700 mb-1.5">Price (PKR) <span class="text-rose-600">*</span></label>
                            <div class="relative">
                                <span class="absolute left-3 top-1/2 -translate-y-1/2 text-stone-500 text-sm font-medium">Rs.</span>
                                <input id="item-price" type="number" step="0.01" wire:model="itemPrice" class="block w-full h-11 pl-11 rounded-lg border-stone-300 bg-white focus:border-brand-500 focus:ring-brand-500 text-sm" placeholder="1500" />
                            </div>
                            @error('itemPrice') <p class="mt-1.5 text-sm text-rose-600">{{ $message }}</p> @enderror
                        </div>

                        {{-- Toggles --}}
                        <div class="grid grid-cols-2 gap-4 pt-2">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="itemIsAvailable" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500 h-4 w-4" />
                                <div>
                                    <div class="text-sm font-medium text-stone-900">In stock</div>
                                    <div class="text-xs text-stone-500">Available to order</div>
                                </div>
                            </label>
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" wire:model="itemIsFeatured" class="rounded border-stone-300 text-brand-600 focus:ring-brand-500 h-4 w-4" />
                                <div>
                                    <div class="text-sm font-medium text-stone-900">Featured</div>
                                    <div class="text-xs text-stone-500">Highlighted on menu</div>
                                </div>
                            </label>
                        </div>
                    </div>

                    <div class="p-6 border-t border-stone-200 flex items-center justify-end gap-2">
                        <button type="button" wire:click="$set('showItemModal', false)" class="h-10 px-4 text-sm font-medium text-stone-600 hover:text-stone-900">Cancel</button>
                        <button type="submit" class="h-10 px-5 rounded-lg bg-brand-600 hover:bg-brand-700 text-white text-sm font-semibold flex items-center gap-2"
                                wire:loading.attr="disabled" wire:target="saveItem">
                            <span wire:loading.remove wire:target="saveItem">{{ $editingItemId ? 'Save changes' : 'Create item' }}</span>
                            <span wire:loading wire:target="saveItem">Saving…</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

</div>
