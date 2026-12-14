<?php

use App\Models\Category;
use App\Models\Role;
use App\Models\Subcategory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Component;

new class extends Component
{
    public ?int $expandedCategoryId = null;
    public bool $showCreateCategory = false;
    public ?int $editingCategoryId = null;
    public ?int $addingSubcategoryTo = null;
    public ?int $editingSubcategoryId = null;
    public array $categoryForm = ['name' => '', 'sort_order' => '0'];
    public array $subcategoryForm = ['name' => '', 'sort_order' => '0'];
    public string $notice = '';
    public bool $modalOpen = false;

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    #[Computed]
    public function categories(): \Illuminate\Database\Eloquent\Collection
    {
        return Category::query()->with('subcategories')->orderBy('sort_order')->orderBy('name')->get();
    }

    // Conservado por compatibilidad con las pruebas y cualquier llamada existente.
    // La interacción normal del acordeón se realiza localmente con Alpine.js.
    public function toggleCategory(int $categoryId): void
    {
        $this->authorizeAccess();
        Category::query()->findOrFail($categoryId);
        $this->expandedCategoryId = $this->expandedCategoryId === $categoryId ? null : $categoryId;
        $this->cancelCategoryForm();
        $this->cancelSubcategoryForm();
    }

    public function startCreatingCategory(): void
    {
        $this->authorizeAccess();
        $this->cancelSubcategoryForm();
        $this->cancelCategoryForm();
        $this->notice = '';
        $this->showCreateCategory = true;
        $this->modalOpen = true;
    }

    public function startEditingCategory(int $categoryId): void
    {
        $this->authorizeAccess();
        $category = Category::query()->findOrFail($categoryId);
        $this->cancelSubcategoryForm();
        $this->cancelCategoryForm();
        $this->notice = '';
        $this->expandedCategoryId = $categoryId;
        $this->editingCategoryId = $categoryId;
        $this->categoryForm = ['name' => $category->name, 'sort_order' => $category->sort_order];
        $this->modalOpen = true;
    }

    public function cancelCategoryForm(): void
    {
        $this->showCreateCategory = false;
        $this->editingCategoryId = null;
        $this->categoryForm = ['name' => '', 'sort_order' => '0'];
        $this->modalOpen = false;
        $this->resetValidation();
    }

    public function saveCategory(): void
    {
        $this->authorizeAccess();
        $category = $this->editingCategoryId === null ? null : Category::query()->findOrFail($this->editingCategoryId);
        $validated = $this->validate([
            'categoryForm.name' => ['required', 'string', 'max:120', Rule::unique('categories', 'name')->ignore($category)],
            'categoryForm.sort_order' => ['required', 'integer', 'between:0,65535'],
        ], $this->messages());
        $name = Str::squish($validated['categoryForm']['name']);
        $slug = Str::slug($name);
        if ($name === '' || $slug === '') {
            $this->addError('categoryForm.name', 'Ingresa un nombre con letras o números.');
            return;
        }
        if (Category::query()->where('name', $name)->when($category, fn ($query) => $query->whereKeyNot($category->id))->exists()
            || Category::query()->where('slug', $slug)->when($category, fn ($query) => $query->whereKeyNot($category->id))->exists()) {
            $this->addError('categoryForm.name', 'Ya existe una categoría con este nombre o uno equivalente.');
            return;
        }
        if ($category === null) {
            $category = Category::query()->create(['name' => $name, 'slug' => $slug, 'sort_order' => (int) $validated['categoryForm']['sort_order']]);
            $this->notice = 'Categoría creada correctamente.';
        } else {
            $category->update(['name' => $name, 'sort_order' => (int) $validated['categoryForm']['sort_order']]);
            $this->notice = 'Categoría guardada correctamente.';
        }
        $this->expandedCategoryId = $category->id;
        $this->cancelCategoryForm();
    }

    public function toggleCategoryStatus(int $categoryId): void
    {
        $this->authorizeAccess();
        $category = Category::query()->findOrFail($categoryId);
        $category->update(['is_active' => ! $category->is_active]);
        $this->expandedCategoryId = $categoryId;
        $this->notice = $category->is_active ? 'Categoría activada.' : 'Categoría desactivada.';
    }

    public function startAddingSubcategory(int $categoryId): void
    {
        $this->authorizeAccess();
        Category::query()->findOrFail($categoryId);
        $this->cancelCategoryForm();
        $this->cancelSubcategoryForm();
        $this->notice = '';
        $this->expandedCategoryId = $categoryId;
        $this->addingSubcategoryTo = $categoryId;
        $this->modalOpen = true;
    }

    public function startEditingSubcategory(int $subcategoryId): void
    {
        $this->authorizeAccess();
        $subcategory = Subcategory::query()->findOrFail($subcategoryId);
        $this->cancelCategoryForm();
        $this->cancelSubcategoryForm();
        $this->notice = '';
        $this->expandedCategoryId = $subcategory->category_id;
        $this->addingSubcategoryTo = $subcategory->category_id;
        $this->editingSubcategoryId = $subcategoryId;
        $this->subcategoryForm = ['name' => $subcategory->name, 'sort_order' => $subcategory->sort_order];
        $this->modalOpen = true;
    }

    public function cancelSubcategoryForm(): void
    {
        $this->addingSubcategoryTo = null;
        $this->editingSubcategoryId = null;
        $this->subcategoryForm = ['name' => '', 'sort_order' => '0'];
        $this->modalOpen = false;
        $this->resetValidation();
    }

    public function cancelModal(): void
    {
        $this->cancelCategoryForm();
        $this->cancelSubcategoryForm();
    }

    public function saveSubcategory(): void
    {
        $this->authorizeAccess();
        abort_unless($this->addingSubcategoryTo !== null, 404);
        $category = Category::query()->findOrFail($this->addingSubcategoryTo);
        $subcategory = $this->editingSubcategoryId === null ? null : $category->subcategories()->findOrFail($this->editingSubcategoryId);
        $validated = $this->validate([
            'subcategoryForm.name' => ['required', 'string', 'max:120', Rule::unique('subcategories', 'name')->where('category_id', $category->id)->ignore($subcategory)],
            'subcategoryForm.sort_order' => ['required', 'integer', 'between:0,65535'],
        ], $this->messages());
        $name = Str::squish($validated['subcategoryForm']['name']);
        $slug = Str::slug($name);
        if ($name === '' || $slug === '') {
            $this->addError('subcategoryForm.name', 'Ingresa un nombre con letras o números.');
            return;
        }
        if ($category->subcategories()->where('name', $name)->when($subcategory, fn ($query) => $query->whereKeyNot($subcategory->id))->exists()
            || $category->subcategories()->where('slug', $slug)->when($subcategory, fn ($query) => $query->whereKeyNot($subcategory->id))->exists()) {
            $this->addError('subcategoryForm.name', 'Ya existe una subcategoría con este nombre o uno equivalente en esta categoría.');
            return;
        }
        if ($subcategory === null) {
            $category->subcategories()->create(['name' => $name, 'slug' => $slug, 'sort_order' => (int) $validated['subcategoryForm']['sort_order']]);
            $this->notice = 'Subcategoría creada correctamente.';
        } else {
            $subcategory->update(['name' => $name, 'sort_order' => (int) $validated['subcategoryForm']['sort_order']]);
            $this->notice = 'Subcategoría guardada correctamente.';
        }
        $this->expandedCategoryId = $category->id;
        $this->cancelSubcategoryForm();
    }

    public function toggleSubcategoryStatus(int $subcategoryId): void
    {
        $this->authorizeAccess();
        $subcategory = Subcategory::query()->findOrFail($subcategoryId);
        $subcategory->update(['is_active' => ! $subcategory->is_active]);
        $this->expandedCategoryId = $subcategory->category_id;
        $this->notice = $subcategory->is_active ? 'Subcategoría activada.' : 'Subcategoría desactivada.';
    }

    private function messages(): array
    {
        return [
            '*.name.required' => 'Ingresa un nombre.',
            '*.name.string' => 'Ingresa un nombre válido.',
            '*.name.max' => 'El nombre no puede superar los 120 caracteres.',
            '*.name.unique' => 'Este nombre ya está en uso.',
            '*.sort_order.required' => 'Ingresa un orden.',
            '*.sort_order.integer' => 'El orden debe ser un número entero.',
            '*.sort_order.between' => 'El orden debe estar entre 0 y 65535.',
        ];
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user?->is_active && in_array($user?->role?->name, [Role::SuperAdmin, Role::Admin, Role::Operator], true), 403);
    }
};
?>

<style>[x-cloak] { display: none !important; }</style>

<div class="grid min-w-0 gap-5"
    x-data="{ openId: @js($expandedCategoryId), serverExpandedId: @js($expandedCategoryId) }"
    x-effect="if ($wire.expandedCategoryId !== serverExpandedId) { serverExpandedId = $wire.expandedCategoryId; openId = serverExpandedId; }">
    <div class="flex min-w-0 flex-wrap items-center justify-between gap-4">
        <p class="min-w-0 max-w-xl text-sm leading-6 text-junmi-blue/70">Organiza las categorías y subcategorías que verán tus clientes en el catálogo.</p>
        <button type="button" wire:click="startCreatingCategory"
            class="inline-flex min-h-12 min-w-44 items-center justify-center gap-2 rounded-2xl border border-[#e1b44d] bg-[#facd6b] px-5 py-3 font-bold text-[#0742a0] shadow-[0_4px_0_#dba746] transition hover:bg-[#ffe09a] active:translate-y-0.5 active:shadow-[0_2px_0_#dba746] focus-visible:outline-3 focus-visible:outline-offset-2 focus-visible:outline-junmi-coral">
            <x-admin.icon name="plus" class="size-5" /> Nueva categoría
        </button>
    </div>

    @if ($notice !== '')
        <div role="status" class="rounded-2xl border border-junmi-blue/15 bg-white px-4 py-3 text-sm font-bold text-junmi-blue">{{ $notice }}</div>
    @endif

    @if ($this->categories->isEmpty())
        <div class="rounded-3xl border border-dashed border-junmi-blue/20 bg-white px-5 py-8 text-center">
            <x-admin.icon name="folders" class="mx-auto size-7 text-junmi-blue/50" />
            <p class="mt-3 font-bold">Aún no hay categorías</p>
            <p class="mt-1 text-sm text-junmi-blue/70">Crea la primera para organizar tu catálogo.</p>
        </div>
    @else
        <div class="grid min-w-0 gap-3">
            @foreach ($this->categories as $category)
                <section wire:key="category-{{ $category->id }}" x-bind:class="openId === {{ $category->id }} ? 'border-junmi-blue/40' : 'border-junmi-blue/10'"
                    class="min-w-0 overflow-hidden rounded-3xl border bg-white shadow-sm transition-colors">
                    <button type="button"
                        x-on:click="openId = openId === {{ $category->id }} ? null : {{ $category->id }}"
                        x-bind:aria-expanded="String(openId === {{ $category->id }})"
                        aria-controls="category-panel-{{ $category->id }}"
                        class="flex min-h-18 w-full min-w-0 items-center gap-3 px-4 py-3 text-left focus-visible:outline-3 focus-visible:outline-offset-[-3px] focus-visible:outline-junmi-coral sm:px-5">
                        <span class="flex size-10 shrink-0 items-center justify-center rounded-2xl bg-[#facd6b] text-junmi-blue" aria-hidden="true"><x-admin.icon name="folders" /></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-bold">{{ $category->name }}</span>
                            <span class="mt-0.5 block text-xs text-junmi-blue/65">{{ $category->subcategories->count() }} {{ $category->subcategories->count() === 1 ? 'subcategoría' : 'subcategorías' }} <span aria-hidden="true">·</span> Orden {{ $category->sort_order }}</span>
                        </span>
                        {{-- El estado es metadato, no una acción. Visible también en móvil. --}}
                        <span @class(['shrink-0 rounded-full px-2 py-1 text-[11px] font-bold sm:px-2.5 sm:text-xs', 'bg-junmi-blue/10 text-junmi-blue' => $category->is_active, 'bg-junmi-coral/20 text-junmi-brown' => ! $category->is_active])>{{ $category->is_active ? 'Activa' : 'Inactiva' }}</span>
                        <span class="shrink-0 text-junmi-blue/65" aria-hidden="true">
                            <span x-show="openId !== {{ $category->id }}"><x-admin.icon name="chevron-down" class="size-5" /></span>
                            <span x-show="openId === {{ $category->id }}" x-cloak><x-admin.icon name="chevron-up" class="size-5" /></span>
                        </span>
                    </button>

                    <div id="category-panel-{{ $category->id }}" x-show="openId === {{ $category->id }}" x-cloak
                        class="min-w-0 border-t border-junmi-blue/10 px-4 pb-4 pt-3 sm:px-5">
                        <div class="flex flex-wrap items-center gap-1 border-b border-junmi-blue/10 pb-3">
                            <button type="button" wire:click="startEditingCategory({{ $category->id }})" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-bold hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon name="pencil" class="size-4" /> Editar</button>
                            <button type="button" wire:click="toggleCategoryStatus({{ $category->id }})" class="inline-flex min-h-11 items-center gap-2 rounded-xl px-3 text-sm font-bold text-junmi-brown hover:bg-junmi-coral/10 focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon :name="$category->is_active ? 'circle-off' : 'circle-check'" class="size-4" /> {{ $category->is_active ? 'Desactivar' : 'Activar' }}</button>
                        </div>

                        <div class="mt-4 flex min-w-0 flex-wrap items-center justify-between gap-2">
                            <h3 class="inline-flex items-center gap-2 font-bold"><x-admin.icon name="folder-tree" class="size-5" /> Subcategorías</h3>
                            <button type="button" wire:click="startAddingSubcategory({{ $category->id }})" class="inline-flex min-h-11 items-center gap-2 rounded-2xl border border-[#e8c665] bg-[#fff8dc] px-3 text-sm font-bold hover:bg-[#facd6b] focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon name="plus" class="size-4" /> Subcategoría</button>
                        </div>

                        @if ($category->subcategories->isEmpty())
                            <div class="mt-3 flex min-w-0 items-center gap-3 rounded-2xl border border-dashed border-junmi-blue/20 bg-junmi-cream/40 px-4 py-3">
                                <x-admin.icon name="folder-tree" class="size-5 shrink-0 text-junmi-blue/55" />
                                <p class="min-w-0 text-sm text-junmi-blue/70">Aún no hay subcategorías.</p>
                            </div>
                        @else
                            <ul class="mt-3 grid min-w-0 gap-2">
                                @foreach ($category->subcategories as $subcategory)
                                    <li wire:key="subcategory-{{ $subcategory->id }}" class="flex min-w-0 flex-wrap items-center gap-2 rounded-2xl border border-junmi-blue/10 bg-junmi-cream/35 px-3 py-2 sm:flex-nowrap">
                                        <div class="min-w-0 flex-1">
                                            <p class="break-words text-sm font-bold">{{ $subcategory->name }}</p>
                                            <p class="text-xs text-junmi-blue/60">Orden {{ $subcategory->sort_order }}</p>
                                        </div>
                                        <span @class(['shrink-0 rounded-full px-2 py-1 text-xs font-bold', 'bg-junmi-blue/10 text-junmi-blue' => $subcategory->is_active, 'bg-junmi-coral/20 text-junmi-brown' => ! $subcategory->is_active])>{{ $subcategory->is_active ? 'Activa' : 'Inactiva' }}</span>
                                        <div class="flex w-full shrink-0 items-center justify-end gap-1 sm:w-auto">
                                            <button type="button" wire:click="startEditingSubcategory({{ $subcategory->id }})" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-bold hover:bg-white focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon name="pencil" class="size-4" /> Editar</button>
                                            <button type="button" wire:click="toggleSubcategoryStatus({{ $subcategory->id }})" class="inline-flex min-h-11 items-center gap-1.5 rounded-xl px-2 text-sm font-bold text-junmi-brown hover:bg-white focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon :name="$subcategory->is_active ? 'circle-off' : 'circle-check'" class="size-4" /> {{ $subcategory->is_active ? 'Desactivar' : 'Activar' }}</button>
                                        </div>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                    </div>
                </section>
            @endforeach
        </div>
    @endif

    <x-admin.modal :title="$addingSubcategoryTo !== null ? ($editingSubcategoryId === null ? 'Nueva subcategoría' : 'Editar subcategoría') : ($editingCategoryId === null ? 'Nueva categoría' : 'Editar categoría')">
        @if ($addingSubcategoryTo !== null)
            <p class="mb-4 text-sm text-junmi-blue/70">Dentro de {{ $this->categories->firstWhere('id', $addingSubcategoryTo)?->name }}</p>
            <form wire:submit="saveSubcategory" class="grid min-w-0 gap-4">
                @include('admin.partials.subcategory-fields')
                <div class="sticky bottom-0 -mx-5 -mb-5 flex flex-wrap items-center justify-end gap-2 border-t border-junmi-blue/10 bg-white px-5 py-4 sm:-mx-6 sm:-mb-5 sm:px-6">
                    <button type="button" wire:click="cancelModal" class="min-h-11 rounded-xl px-3 font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral">Cancelar</button>
                    <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveSubcategory" class="w-auto! min-w-28">
                        <span wire:loading.remove wire:target="saveSubcategory">Guardar</span><span wire:loading wire:target="saveSubcategory">Guardando…</span>
                    </x-admin.button>
                </div>
            </form>
        @else
            <form wire:submit="saveCategory" class="grid min-w-0 gap-4">
                @include('admin.partials.category-fields')
                <div class="sticky bottom-0 -mx-5 -mb-5 flex flex-wrap items-center justify-end gap-2 border-t border-junmi-blue/10 bg-white px-5 py-4 sm:-mx-6 sm:-mb-5 sm:px-6">
                    <button type="button" wire:click="cancelModal" class="min-h-11 rounded-xl px-3 font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral">Cancelar</button>
                    <x-admin.button type="submit" wire:loading.attr="disabled" wire:target="saveCategory" class="w-auto! min-w-28">
                        <span wire:loading.remove wire:target="saveCategory">Guardar</span><span wire:loading wire:target="saveCategory">Guardando…</span>
                    </x-admin.button>
                </div>
            </form>
        @endif
    </x-admin.modal>
</div>
