<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\Role;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

new class extends Component
{
    use WithPagination;

    public string $search = '';
    public string $categoryId = '';
    public string $subcategoryId = '';
    public string $status = '';
    public string $notice = '';
    public string $error = '';

    public function mount(): void
    {
        $this->authorizeAccess();
    }

    /** @return Collection<int, Category> */
    #[Computed]
    public function categories(): Collection
    {
        return Category::query()->orderBy('sort_order')->orderBy('name')->get();
    }

    /** @return Collection<int, Subcategory> */
    #[Computed]
    public function subcategories(): Collection
    {
        return $this->categoryId === ''
            ? new Collection
            : Subcategory::query()->where('category_id', $this->categoryId)->orderBy('sort_order')->orderBy('name')->get();
    }

    /** @return LengthAwarePaginator<Product> */
    #[Computed]
    public function products(): LengthAwarePaginator
    {
        $this->authorizeAccess();

        return Product::query()
            ->with(['category', 'subcategory', 'primaryImage', 'presentations'])
            ->when(trim($this->search) !== '', fn ($query) => $query->whereRaw('LOWER(name) LIKE ?', ['%'.mb_strtolower(trim($this->search)).'%']))
            ->when($this->categoryId !== '', fn ($query) => $query->where('category_id', $this->categoryId))
            ->when($this->subcategoryId !== '', fn ($query) => $query->where('subcategory_id', $this->subcategoryId))
            ->when(in_array($this->status, [Product::Draft, Product::Active, Product::Inactive], true), fn ($query) => $query->where('status', $this->status))
            ->latest()
            ->paginate(12);
    }

    public function updatedSearch(): void { $this->resetPage(); }
    public function updatedCategoryId(): void { $this->subcategoryId = ''; $this->resetPage(); }
    public function updatedSubcategoryId(): void { $this->resetPage(); }
    public function updatedStatus(): void { $this->resetPage(); }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->categoryId = '';
        $this->subcategoryId = '';
        $this->status = '';
        $this->resetPage();
    }

    public function toggleStatus(int $productId): void
    {
        $this->authorizeAccess();
        $product = Product::query()->findOrFail($productId);
        $this->notice = '';
        $this->error = '';

        if ($product->status === Product::Active) {
            $product->update(['status' => Product::Inactive]);
            $this->notice = 'Producto desactivado.';
            return;
        }

        if (! $product->isReadyForPublication()) {
            $this->error = 'Completa la descripción, clasificación, imagen principal y una presentación activa con precio antes de publicar.';
            return;
        }

        $product->update(['status' => Product::Active]);
        $this->notice = 'Producto activado.';
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user?->is_active && in_array($user?->role?->name, [Role::SuperAdmin, Role::Admin, Role::Operator], true), 403);
    }
};
?>

<div class="grid min-w-0 gap-5">
    <div class="flex min-w-0 flex-wrap items-center justify-between gap-4">
        <p class="min-w-0 max-w-xl text-sm leading-6 text-junmi-blue/70">Administra lo que vendes y las presentaciones disponibles para cada producto.</p>
        <a href="{{ route('admin.products.create') }}" class="junmi-button junmi-button--yellow flex min-h-13 w-auto! items-center justify-center gap-2"><x-admin.icon name="plus" /> Nuevo producto</a>
    </div>

    @if ($notice !== '') <p role="status" class="rounded-2xl border border-junmi-blue/15 bg-white px-4 py-3 text-sm font-bold">{{ $notice }}</p> @endif
    @if ($error !== '') <p role="alert" class="rounded-2xl border border-junmi-brown/20 bg-white px-4 py-3 text-sm font-bold text-junmi-brown">{{ $error }}</p> @endif

    <section class="min-w-0 rounded-3xl border border-junmi-blue/10 bg-white p-4 shadow-sm sm:p-5" aria-label="Buscar y filtrar productos">
        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
            <div class="junmi-field min-w-0 sm:col-span-2 lg:col-span-1"><label for="product-search">Buscar por nombre</label><input id="product-search" type="search" wire:model.live.debounce.300ms="search" class="junmi-input" placeholder="Nombre del producto"></div>
            <div class="junmi-field min-w-0"><label for="product-category-filter">Categoría</label><select id="product-category-filter" wire:model.live="categoryId" class="junmi-input"><option value="">Todas</option>@foreach($this->categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
            <div class="junmi-field min-w-0"><label for="product-subcategory-filter">Subcategoría</label><select id="product-subcategory-filter" wire:model.live="subcategoryId" class="junmi-input" @if($categoryId === '') disabled @endif><option value="">Todas</option>@foreach($this->subcategories as $subcategory)<option value="{{ $subcategory->id }}">{{ $subcategory->name }}</option>@endforeach</select></div>
            <div class="junmi-field min-w-0"><label for="product-status-filter">Estado</label><select id="product-status-filter" wire:model.live="status" class="junmi-input"><option value="">Todos</option><option value="draft">Borrador</option><option value="active">Activo</option><option value="inactive">Inactivo</option></select></div>
        </div>
        @if ($search !== '' || $categoryId !== '' || $subcategoryId !== '' || $status !== '') <button type="button" wire:click="clearFilters" class="mt-3 min-h-11 rounded-xl px-3 text-sm font-bold underline underline-offset-4 focus-visible:outline-3 focus-visible:outline-junmi-coral">Limpiar filtros</button> @endif
    </section>

    @if ($this->products->isEmpty())
        <section class="rounded-3xl border border-dashed border-junmi-blue/20 bg-white px-5 py-10 text-center">
            <x-admin.icon name="package" class="mx-auto size-9 text-junmi-blue/50" />
            <h2 class="mt-3 font-bold">{{ $search !== '' || $categoryId !== '' || $subcategoryId !== '' || $status !== '' ? 'No hay productos con esos filtros' : 'Aún no hay productos' }}</h2>
            <p class="mt-1 text-sm text-junmi-blue/70">{{ $search !== '' || $categoryId !== '' || $subcategoryId !== '' || $status !== '' ? 'Prueba otros criterios de búsqueda.' : 'Crea el primero cuando tengas la información lista.' }}</p>
        </section>
    @else
        <div class="grid min-w-0 gap-3">
            @foreach ($this->products as $product)
                @php
                    $priced = $product->presentations->filter(fn ($presentation) => $presentation->is_active && $presentation->price !== null)->pluck('price')->map(fn ($price) => (float) $price);
                    $minPrice = $priced->min();
                    $maxPrice = $priced->max();
                    $statusLabel = match ($product->status) { 'active' => 'Activo', 'inactive' => 'Inactivo', default => 'Borrador' };
                @endphp
                <article wire:key="product-{{ $product->id }}" class="flex min-w-0 flex-col gap-4 rounded-3xl border border-junmi-blue/10 bg-white p-4 shadow-sm sm:flex-row sm:items-center">
                    <div class="flex min-w-0 flex-1 gap-3">
                        <div class="flex size-20 shrink-0 items-center justify-center overflow-hidden rounded-2xl bg-junmi-cream text-junmi-blue/45">
                            @if ($product->primaryImage)
                                <img src="{{ Storage::disk('public')->url($product->primaryImage->path) }}" alt="" class="size-full object-cover">
                            @else
                                <x-admin.icon name="package" class="size-8" />
                            @endif
                        </div>
                        <div class="min-w-0 flex-1">
                            <h2 class="break-words font-bold">{{ $product->name }}</h2>
                            <p class="mt-1 text-sm text-junmi-blue/65">{{ $product->category->name }}@if($product->subcategory) · {{ $product->subcategory->name }}@endif</p>
                            <p class="mt-1 text-xs text-junmi-blue/60">{{ $product->presentations->count() }} {{ $product->presentations->count() === 1 ? 'presentación' : 'presentaciones' }}</p>
                        </div>
                    </div>
                    <div class="flex min-w-0 flex-wrap items-center justify-between gap-3 border-t border-junmi-blue/10 pt-3 sm:w-64 sm:shrink-0 sm:border-l sm:border-t-0 sm:pl-4 sm:pt-0">
                        <div>
                            <p class="text-xs text-junmi-blue/60">Precio</p>
                            <p class="font-bold">@if($minPrice === null) Sin precio @elseif($minPrice === $maxPrice) CLP {{ number_format($minPrice, 2, ',', '.') }} @else CLP {{ number_format($minPrice, 2, ',', '.') }} – {{ number_format($maxPrice, 2, ',', '.') }} @endif</p>
                            <span @class(['mt-1 inline-flex rounded-full px-2.5 py-1 text-xs font-bold', 'bg-junmi-blue/10 text-junmi-blue' => $product->status === Product::Active, 'bg-junmi-coral/20 text-junmi-brown' => $product->status === Product::Inactive, 'bg-junmi-yellow/35 text-junmi-brown' => $product->status === Product::Draft])>{{ $statusLabel }}</span>
                        </div>
                        <div class="flex items-center gap-1">
                            <a href="{{ route('admin.products.edit', $product) }}" class="inline-flex min-h-11 items-center gap-1 rounded-xl px-2 text-sm font-bold hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon name="pencil" class="size-4" /> Editar</a>
                            <button type="button" wire:click="toggleStatus({{ $product->id }})" class="inline-flex min-h-11 items-center gap-1 rounded-xl px-2 text-sm font-bold hover:bg-junmi-cream focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon :name="$product->status === Product::Active ? 'circle-off' : 'circle-check'" class="size-4" /> {{ $product->status === Product::Active ? 'Desactivar' : 'Activar' }}</button>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
        <div>{{ $this->products->links() }}</div>
    @endif
</div>
