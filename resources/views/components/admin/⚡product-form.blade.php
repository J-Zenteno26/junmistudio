<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPresentation;
use App\Models\Role;
use App\Models\Subcategory;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithFileUploads;

new class extends Component
{
    use WithFileUploads;

    public ?int $productId = null;
    public string $name = '';
    public string $description = '';
    public string $categoryId = '';
    public string $subcategoryId = '';
    public string $status = Product::Draft;
    public array $presentations = [];
    public $mainImage = null;
    public array $additionalImages = [];
    public array $removedImageIds = [];

    public function mount(?int $productId = null): void
    {
        $this->authorizeAccess();
        $this->productId = $productId;

        if ($productId !== null) {
            $product = Product::query()->with('presentations')->findOrFail($productId);
            $this->name = $product->name;
            $this->description = $product->description ?? '';
            $this->categoryId = (string) $product->category_id;
            $this->subcategoryId = $product->subcategory_id === null ? '' : (string) $product->subcategory_id;
            $this->status = $product->status;
            $this->presentations = $product->presentations->map(fn (ProductPresentation $presentation): array => [
                'id' => $presentation->id,
                'name' => $presentation->name,
                'sku' => $presentation->sku ?? '',
                'price' => $presentation->price ?? '',
                'stock' => $presentation->stock,
                'is_active' => $presentation->is_active,
            ])->all();
        }

        if ($this->presentations === []) {
            $this->presentations[] = $this->blankPresentation();
        }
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
        return $this->categoryId === '' ? new Collection : Subcategory::query()
            ->where('category_id', $this->categoryId)->orderBy('sort_order')->orderBy('name')->get();
    }

    /** @return Collection<int, ProductImage> */
    #[Computed]
    public function existingImages(): Collection
    {
        return $this->productId === null ? new Collection : ProductImage::query()
            ->where('product_id', $this->productId)->orderByDesc('is_primary')->orderBy('sort_order')->get();
    }

    public function updatedCategoryId(): void
    {
        $this->subcategoryId = '';
    }

    public function addPresentation(): void
    {
        $this->authorizeAccess();
        $this->presentations[] = $this->blankPresentation('');
    }

    public function removeNewPresentation(int $index): void
    {
        $this->authorizeAccess();
        if (count($this->presentations) > 1 && isset($this->presentations[$index]) && empty($this->presentations[$index]['id'])) {
            array_splice($this->presentations, $index, 1);
        }
    }

    public function togglePresentation(int $index): void
    {
        $this->authorizeAccess();
        abort_unless(isset($this->presentations[$index]), 404);
        $this->presentations[$index]['is_active'] = ! $this->presentations[$index]['is_active'];
    }

    public function toggleImageRemoval(int $imageId): void
    {
        $this->authorizeAccess();
        abort_unless($this->productId !== null, 404);
        ProductImage::query()->where('product_id', $this->productId)->findOrFail($imageId);
        $this->removedImageIds = in_array($imageId, $this->removedImageIds, true)
            ? array_values(array_diff($this->removedImageIds, [$imageId]))
            : [...$this->removedImageIds, $imageId];
    }

    public function clearMainImage(): void
    {
        $this->mainImage = null;
    }

    public function removeAdditionalImage(int $index): void
    {
        if (isset($this->additionalImages[$index])) {
            array_splice($this->additionalImages, $index, 1);
        }
    }

    public function save(): void
    {
        $this->authorizeAccess();
        $product = $this->productId === null ? null : Product::query()->findOrFail($this->productId);
        $validated = $this->validate([
            'name' => ['required', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:10000'],
            'categoryId' => ['required', 'integer', Rule::exists('categories', 'id')],
            'subcategoryId' => ['nullable', 'integer', Rule::exists('subcategories', 'id')->where('category_id', $this->categoryId)],
            'status' => ['required', Rule::in([Product::Draft, Product::Active, Product::Inactive])],
            'presentations' => ['required', 'array', 'min:1', 'max:30'],
            'presentations.*.name' => ['required', 'string', 'max:120'],
            'presentations.*.sku' => ['nullable', 'string', 'max:80'],
            'presentations.*.price' => ['nullable', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'presentations.*.stock' => ['required', 'integer', 'min:0', 'max:999999999'],
            'presentations.*.is_active' => ['required', 'boolean'],
            'mainImage' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'additionalImages' => ['array', 'max:8'],
            'additionalImages.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], $this->messages());

        $name = Str::squish($validated['name']);
        $slug = Str::slug($name);
        if ($slug === '' || Product::query()->where('slug', $slug)->when($product, fn ($query) => $query->whereKeyNot($product->id))->exists()) {
            $this->addError('name', 'El nombre no permite crear un identificador único.');
            return;
        }

        $category = Category::query()->findOrFail($validated['categoryId']);
        $subcategory = $this->subcategoryId === '' ? null : Subcategory::query()->findOrFail($this->subcategoryId);
        $seenNames = [];
        $seenSkus = [];
        foreach ($validated['presentations'] as $index => $entry) {
            $entryId = $this->presentations[$index]['id'] ?? null;
            if ($entryId !== null) {
                abort_unless($product?->presentations()->whereKey($entryId)->exists(), 404);
            }
            $presentationName = Str::squish($entry['name']);
            $nameKey = mb_strtolower($presentationName);
            $sku = Str::upper(trim($entry['sku'] ?? ''));
            if ($presentationName === '' || in_array($nameKey, $seenNames, true)) {
                $this->addError("presentations.$index.name", 'Usa un nombre diferente para cada presentación.');
            }
            if ($sku !== '' && (in_array($sku, $seenSkus, true) || ProductPresentation::query()->where('sku', $sku)->when($entryId, fn ($query) => $query->whereKeyNot($entryId))->exists())) {
                $this->addError("presentations.$index.sku", 'Este SKU ya está en uso.');
            }
            $seenNames[] = $nameKey;
            if ($sku !== '') {
                $seenSkus[] = $sku;
            }
        }

        if ($validated['status'] === Product::Active) {
            if (! $category->is_active || ($subcategory !== null && ! $subcategory->is_active)) {
                $this->addError('categoryId', 'Activa la clasificación antes de publicar el producto.');
            }
            if (blank($validated['description'] ?? null)) {
                $this->addError('description', 'Agrega una descripción antes de publicar.');
            }
            $hasMainImage = $this->mainImage !== null || ($product?->primaryImage !== null && ! in_array($product->primaryImage->id, $this->removedImageIds, true));
            if (! $hasMainImage) {
                $this->addError('mainImage', 'Agrega una imagen principal antes de publicar.');
            }
            if (! collect($validated['presentations'])->contains(fn (array $entry): bool => $entry['is_active'] && filled($entry['price'] ?? null))) {
                $this->addError('presentations', 'Agrega una presentación activa con precio antes de publicar.');
            }
        }

        if ($this->getErrorBag()->isNotEmpty()) {
            return;
        }

        $storedPaths = [];
        $removedPaths = [];
        try {
            DB::transaction(function () use ($product, $validated, $name, $slug, &$storedPaths, &$removedPaths): void {
                $product ??= Product::query()->create([
                    'category_id' => $validated['categoryId'],
                    'subcategory_id' => $this->subcategoryId === '' ? null : $this->subcategoryId,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => $validated['description'] ?? null,
                    'status' => Product::Draft,
                ]);
                $product->update([
                    'category_id' => $validated['categoryId'],
                    'subcategory_id' => $this->subcategoryId === '' ? null : $this->subcategoryId,
                    'name' => $name,
                    'description' => $validated['description'] ?? null,
                    'status' => Product::Draft,
                ]);

                foreach ($validated['presentations'] as $index => $entry) {
                    $values = [
                        'name' => Str::squish($entry['name']),
                        'sku' => filled($entry['sku'] ?? null) ? Str::upper(trim($entry['sku'])) : null,
                        'price' => filled($entry['price'] ?? null) ? $entry['price'] : null,
                        'stock' => (int) $entry['stock'],
                        'is_active' => (bool) $entry['is_active'],
                        'sort_order' => $index * 10,
                    ];
                    $entryId = $this->presentations[$index]['id'] ?? null;
                    if ($entryId === null) {
                        $product->presentations()->create($values);
                    } else {
                        $product->presentations()->findOrFail($entryId)->update($values);
                    }
                }

                $imagesToRemove = $product->images()->whereIn('id', $this->removedImageIds)->get();
                if ($this->mainImage !== null) {
                    $imagesToRemove = $imagesToRemove->merge($product->images()->where('is_primary', true)->get())->unique('id');
                }
                foreach ($imagesToRemove as $image) {
                    $removedPaths[] = $image->path;
                    $image->delete();
                }
                if ($this->mainImage !== null) {
                    $path = $this->mainImage->store('products', 'public');
                    if ($path === false) {
                        throw new RuntimeException('No se pudo guardar la imagen principal.');
                    }
                    $storedPaths[] = $path;
                    $product->images()->create(['path' => $path, 'is_primary' => true, 'sort_order' => 0]);
                }
                foreach ($this->additionalImages as $index => $image) {
                    $path = $image->store('products', 'public');
                    if ($path === false) {
                        throw new RuntimeException('No se pudo guardar una imagen adicional.');
                    }
                    $storedPaths[] = $path;
                    $product->images()->create(['path' => $path, 'is_primary' => false, 'sort_order' => ($index + 1) * 10]);
                }

                if ($validated['status'] === Product::Active && ! $product->fresh()->isReadyForPublication()) {
                    throw ValidationException::withMessages(['status' => 'Completa el producto antes de publicarlo.']);
                }
                $product->update(['status' => $validated['status']]);
                $this->productId = $product->id;
            });
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($storedPaths);
            throw $exception;
        }

        Storage::disk('public')->delete($removedPaths);
        session()->flash('status', 'Producto guardado correctamente.');
        $this->redirectRoute('admin.products.edit', ['product' => $this->productId]);
    }

    private function blankPresentation(string $name = 'Única'): array
    {
        return ['id' => null, 'name' => $name, 'sku' => '', 'price' => '', 'stock' => '0', 'is_active' => true];
    }

    private function messages(): array
    {
        return [
            'name.required' => 'Ingresa el nombre del producto.',
            'name.max' => 'El nombre no puede superar los 160 caracteres.',
            'description.max' => 'La descripción no puede superar los 10000 caracteres.',
            'categoryId.required' => 'Selecciona una categoría.',
            'categoryId.exists' => 'Selecciona una categoría válida.',
            'subcategoryId.exists' => 'La subcategoría debe pertenecer a la categoría seleccionada.',
            'status.in' => 'Selecciona un estado válido.',
            'presentations.min' => 'Agrega al menos una presentación.',
            'presentations.max' => 'Puedes agregar hasta 30 presentaciones.',
            'presentations.*.name.required' => 'Ingresa un nombre para la presentación.',
            'presentations.*.name.max' => 'El nombre de la presentación no puede superar los 120 caracteres.',
            'presentations.*.sku.max' => 'El SKU no puede superar los 80 caracteres.',
            'presentations.*.price.numeric' => 'Ingresa un precio válido.',
            'presentations.*.price.decimal' => 'Usa hasta dos decimales.',
            'presentations.*.price.min' => 'El precio debe ser mayor que cero.',
            'presentations.*.price.max' => 'El precio supera el máximo permitido.',
            'presentations.*.stock.required' => 'Ingresa el stock inicial.',
            'presentations.*.stock.integer' => 'El stock debe ser un número entero.',
            'presentations.*.stock.min' => 'El stock no puede ser negativo.',
            'presentations.*.stock.max' => 'El stock supera el máximo permitido.',
            'mainImage.image' => 'Selecciona una imagen válida.',
            'mainImage.mimes' => 'Usa una imagen JPG, PNG o WebP.',
            'mainImage.max' => 'La imagen principal no puede superar los 5 MB.',
            'additionalImages.max' => 'Puedes subir hasta 8 imágenes adicionales a la vez.',
            'additionalImages.*.image' => 'Selecciona imágenes válidas.',
            'additionalImages.*.mimes' => 'Usa imágenes JPG, PNG o WebP.',
            'additionalImages.*.max' => 'Cada imagen adicional debe pesar menos de 5 MB.',
        ];
    }

    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user?->is_active && in_array($user?->role?->name, [Role::SuperAdmin, Role::Admin, Role::Operator], true), 403);
    }
};
?>

<div class="grid min-w-0 gap-5">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <a href="{{ route('admin.products.index') }}" class="inline-flex min-h-11 items-center rounded-xl text-sm font-bold underline underline-offset-4 focus-visible:outline-3 focus-visible:outline-junmi-coral">Volver a productos</a>
            <p class="text-sm text-junmi-blue/70">{{ $productId === null ? 'Registra un producto y sus opciones comerciales.' : 'Actualiza el producto y sus presentaciones.' }}</p>
        </div>
        <span @class(['rounded-full px-3 py-1.5 text-xs font-bold', 'bg-junmi-yellow/40 text-junmi-brown' => $status === 'draft', 'bg-junmi-blue/10 text-junmi-blue' => $status === 'active', 'bg-junmi-coral/20 text-junmi-brown' => $status === 'inactive'])>{{ match($status) { 'active' => 'Activo', 'inactive' => 'Inactivo', default => 'Borrador' } }}</span>
    </div>

    @if (session('status')) <p role="status" class="rounded-2xl border border-junmi-blue/15 bg-white px-4 py-3 text-sm font-bold">{{ session('status') }}</p> @endif

    <form wire:submit="save" class="grid min-w-0 gap-5">
        <section class="min-w-0 rounded-3xl border border-junmi-blue/10 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="product-general-title">
            <div class="mb-5 flex items-center gap-2"><span class="flex size-9 items-center justify-center rounded-xl bg-junmi-cream"><x-admin.icon name="package" /></span><h2 id="product-general-title" class="text-lg font-bold">Información general</h2></div>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <div class="junmi-field min-w-0 sm:col-span-2"><label for="product-name">Nombre</label><input id="product-name" type="text" wire:model="name" class="junmi-input" maxlength="160" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}">@error('name') <p class="junmi-field-error">{{ $message }}</p> @enderror</div>
                <div class="junmi-field min-w-0 sm:col-span-2"><label for="product-description">Descripción</label><textarea id="product-description" wire:model="description" rows="4" class="junmi-input h-auto! min-h-32 py-3" maxlength="10000" aria-invalid="{{ $errors->has('description') ? 'true' : 'false' }}"></textarea>@error('description') <p class="junmi-field-error">{{ $message }}</p> @enderror</div>
                <div class="junmi-field min-w-0"><label for="product-category">Categoría</label><select id="product-category" wire:model.live="categoryId" class="junmi-input" aria-invalid="{{ $errors->has('categoryId') ? 'true' : 'false' }}"><option value="">Seleccionar categoría</option>@foreach($this->categories as $category)<option value="{{ $category->id }}">{{ $category->name }}{{ $category->is_active ? '' : ' (inactiva)' }}</option>@endforeach</select>@error('categoryId') <p class="junmi-field-error">{{ $message }}</p> @enderror</div>
                <div class="junmi-field min-w-0"><label for="product-subcategory">Subcategoría</label><select id="product-subcategory" wire:model="subcategoryId" class="junmi-input" @if($categoryId === '') disabled @endif aria-invalid="{{ $errors->has('subcategoryId') ? 'true' : 'false' }}"><option value="">Sin subcategoría</option>@foreach($this->subcategories as $subcategory)<option value="{{ $subcategory->id }}">{{ $subcategory->name }}{{ $subcategory->is_active ? '' : ' (inactiva)' }}</option>@endforeach</select>@error('subcategoryId') <p class="junmi-field-error">{{ $message }}</p> @enderror</div>
            </div>
            @if($this->categories->isEmpty()) <p class="mt-4 text-sm text-junmi-brown">Primero crea una <a href="{{ route('admin.categories.index') }}" class="font-bold underline">categoría</a> para clasificar el producto.</p> @endif
        </section>

        <section class="min-w-0 rounded-3xl border border-junmi-blue/10 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="product-images-title">
            <div class="mb-5 flex items-center gap-2"><span class="flex size-9 items-center justify-center rounded-xl bg-junmi-cream"><x-admin.icon name="folders" /></span><div><h2 id="product-images-title" class="text-lg font-bold">Imágenes</h2><p class="text-xs text-junmi-blue/65">JPG, PNG o WebP. Máximo 5 MB por imagen.</p></div></div>
            <div class="grid min-w-0 gap-4 sm:grid-cols-2">
                <div class="junmi-field min-w-0"><label for="product-main-image">Imagen principal</label><input id="product-main-image" type="file" wire:model="mainImage" accept=".jpg,.jpeg,.png,.webp" class="block min-h-13 w-full min-w-0 rounded-2xl border border-junmi-blue/20 bg-white p-3 text-sm file:mr-3 file:rounded-xl file:border-0 file:bg-junmi-cream file:px-3 file:py-2 file:font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral"><p wire:loading wire:target="mainImage" class="mt-2 text-sm">Cargando imagen…</p>@error('mainImage') <p class="junmi-field-error">{{ $message }}</p> @enderror</div>
                <div class="junmi-field min-w-0"><label for="product-more-images">Imágenes adicionales</label><input id="product-more-images" type="file" wire:model="additionalImages" accept=".jpg,.jpeg,.png,.webp" multiple class="block min-h-13 w-full min-w-0 rounded-2xl border border-junmi-blue/20 bg-white p-3 text-sm file:mr-3 file:rounded-xl file:border-0 file:bg-junmi-cream file:px-3 file:py-2 file:font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral"><p wire:loading wire:target="additionalImages" class="mt-2 text-sm">Cargando imágenes…</p>@error('additionalImages')<p class="junmi-field-error">{{ $message }}</p>@enderror @foreach($errors->get('additionalImages.*') as $message)<p class="junmi-field-error">{{ $message }}</p>@endforeach</div>
            </div>
            @if($mainImage && str_starts_with((string) $mainImage->getMimeType(), 'image/'))
                <div class="mt-4 inline-flex max-w-full flex-col gap-2"><img src="{{ $mainImage->temporaryUrl() }}" alt="Vista previa de la nueva imagen principal" class="size-28 rounded-2xl object-cover"><button type="button" wire:click="clearMainImage" class="min-h-11 rounded-xl text-sm font-bold underline focus-visible:outline-3 focus-visible:outline-junmi-coral">Retirar selección</button></div>
            @endif
            @if($additionalImages !== [])
                <div class="mt-4 flex flex-wrap gap-3">
                    @foreach($additionalImages as $index => $image)
                        @if(str_starts_with((string) $image->getMimeType(), 'image/'))
                            <div wire:key="new-image-{{ $index }}" class="flex flex-col items-center gap-1"><img src="{{ $image->temporaryUrl() }}" alt="Vista previa de imagen adicional" class="size-24 rounded-2xl object-cover"><button type="button" wire:click="removeAdditionalImage({{ $index }})" class="min-h-11 rounded-xl px-2 text-xs font-bold underline focus-visible:outline-3 focus-visible:outline-junmi-coral">Retirar</button></div>
                        @endif
                    @endforeach
                </div>
            @endif
            @if($this->existingImages->isNotEmpty())
                <div class="mt-5"><h3 class="text-sm font-bold">Imágenes guardadas</h3><div class="mt-2 flex flex-wrap gap-3">
                    @foreach($this->existingImages as $image)
                        <div wire:key="saved-image-{{ $image->id }}" @class(['flex flex-col items-center gap-1 rounded-2xl border border-junmi-blue/10 p-2', 'opacity-50' => in_array($image->id, $removedImageIds, true)])>
                            <img src="{{ Storage::disk('public')->url($image->path) }}" alt="{{ $image->is_primary ? 'Imagen principal actual' : 'Imagen adicional' }}" class="size-24 rounded-xl object-cover">
                            <span class="text-xs font-bold">{{ $image->is_primary ? 'Principal' : 'Adicional' }}</span>
                            <button type="button" wire:click="toggleImageRemoval({{ $image->id }})" class="min-h-11 rounded-xl px-2 text-xs font-bold underline focus-visible:outline-3 focus-visible:outline-junmi-coral">{{ in_array($image->id, $removedImageIds, true) ? 'Conservar' : 'Retirar' }}</button>
                        </div>
                    @endforeach
                </div></div>
            @endif
        </section>

        <section class="min-w-0 rounded-3xl border border-junmi-blue/10 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="product-presentations-title">
            <div class="mb-5 flex flex-wrap items-center justify-between gap-3"><div class="flex items-center gap-2"><span class="flex size-9 items-center justify-center rounded-xl bg-junmi-cream"><x-admin.icon name="package" /></span><div><h2 id="product-presentations-title" class="text-lg font-bold">Presentaciones</h2><p class="text-xs text-junmi-blue/65">La primera puede ser «Única» para un producto sencillo.</p></div></div><button type="button" wire:click="addPresentation" class="inline-flex min-h-11 items-center gap-1 rounded-2xl border border-junmi-blue/25 px-3 text-sm font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral"><x-admin.icon name="plus" class="size-4" /> Agregar</button></div>
            @error('presentations') <p class="junmi-field-error mb-3">{{ $message }}</p> @enderror
            <div class="grid min-w-0 gap-3">
                @foreach($presentations as $index => $presentation)
                    <div wire:key="presentation-{{ $presentation['id'] ?? 'new-'.$index }}" class="min-w-0 rounded-2xl border border-junmi-blue/10 bg-junmi-cream/35 p-4">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2"><h3 class="font-bold">Presentación {{ $index + 1 }}</h3><div class="flex items-center gap-2"><button type="button" wire:click="togglePresentation({{ $index }})" class="min-h-11 rounded-xl px-2 text-sm font-bold underline underline-offset-4 focus-visible:outline-3 focus-visible:outline-junmi-coral">{{ $presentation['is_active'] ? 'Desactivar' : 'Activar' }}</button>@if(empty($presentation['id']) && count($presentations) > 1)<button type="button" wire:click="removeNewPresentation({{ $index }})" class="min-h-11 rounded-xl px-2 text-sm font-bold underline underline-offset-4 focus-visible:outline-3 focus-visible:outline-junmi-coral">Quitar</button>@endif</div></div>
                        <div class="grid min-w-0 gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div class="junmi-field min-w-0"><label for="presentation-name-{{ $index }}">Nombre</label><input id="presentation-name-{{ $index }}" type="text" wire:model="presentations.{{ $index }}.name" class="junmi-input" maxlength="120" aria-invalid="{{ $errors->has('presentations.'.$index.'.name') ? 'true' : 'false' }}">@error('presentations.'.$index.'.name')<p class="junmi-field-error">{{ $message }}</p>@enderror</div>
                            <div class="junmi-field min-w-0"><label for="presentation-sku-{{ $index }}">SKU (opcional)</label><input id="presentation-sku-{{ $index }}" type="text" wire:model="presentations.{{ $index }}.sku" class="junmi-input" maxlength="80" aria-invalid="{{ $errors->has('presentations.'.$index.'.sku') ? 'true' : 'false' }}">@error('presentations.'.$index.'.sku')<p class="junmi-field-error">{{ $message }}</p>@enderror</div>
                            <div class="junmi-field min-w-0"><label for="presentation-price-{{ $index }}">Precio (CLP)</label><input id="presentation-price-{{ $index }}" type="text" inputmode="decimal" wire:model="presentations.{{ $index }}.price" class="junmi-input" placeholder="Ej. 12000" aria-invalid="{{ $errors->has('presentations.'.$index.'.price') ? 'true' : 'false' }}">@error('presentations.'.$index.'.price')<p class="junmi-field-error">{{ $message }}</p>@enderror</div>
                            <div class="junmi-field min-w-0"><label for="presentation-stock-{{ $index }}">Stock inicial</label><input id="presentation-stock-{{ $index }}" type="number" inputmode="numeric" min="0" step="1" wire:model="presentations.{{ $index }}.stock" class="junmi-input" aria-invalid="{{ $errors->has('presentations.'.$index.'.stock') ? 'true' : 'false' }}">@error('presentations.'.$index.'.stock')<p class="junmi-field-error">{{ $message }}</p>@enderror</div>
                        </div>
                        <p class="mt-2 text-xs text-junmi-blue/65">{{ $presentation['is_active'] ? 'Disponible para publicar' : 'Presentación desactivada' }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section class="min-w-0 rounded-3xl border border-junmi-blue/10 bg-white p-5 shadow-sm sm:p-6" aria-labelledby="product-publication-title">
            <div class="mb-4 flex items-center gap-2"><span class="flex size-9 items-center justify-center rounded-xl bg-junmi-cream"><x-admin.icon name="circle-check" /></span><h2 id="product-publication-title" class="text-lg font-bold">Publicación</h2></div>
            <div class="junmi-field max-w-sm"><label for="product-status">Estado</label><select id="product-status" wire:model="status" class="junmi-input" aria-invalid="{{ $errors->has('status') ? 'true' : 'false' }}"><option value="draft">Borrador</option><option value="active">Activo</option><option value="inactive">Inactivo</option></select>@error('status')<p class="junmi-field-error">{{ $message }}</p>@enderror</div>
            <p class="mt-3 max-w-2xl text-sm text-junmi-blue/65">Para activar se requieren descripción, categoría activa, imagen principal y al menos una presentación activa con precio. Guardar como borrador no publica el producto.</p>
        </section>

        <div class="flex flex-wrap items-center justify-end gap-3 pb-6">
            <a href="{{ route('admin.products.index') }}" class="inline-flex min-h-11 items-center rounded-xl px-4 font-bold focus-visible:outline-3 focus-visible:outline-junmi-coral">Cancelar</a>
            <x-admin.button variant="yellow" type="submit" wire:loading.attr="disabled" wire:target="save" class="w-auto! min-w-44"><span wire:loading.remove wire:target="save">Guardar producto</span><span wire:loading wire:target="save">Guardando…</span></x-admin.button>
        </div>
    </form>
</div>
