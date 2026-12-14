<?php

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductPresentation;
use App\Models\Role;
use App\Models\Subcategory;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

function productAdmin(string $roleName = Role::Admin): User
{
    return User::factory()->for(Role::factory()->create(['name' => $roleName]))->create();
}

function productImageUpload(): UploadedFile
{
    return UploadedFile::fake()->createWithContent('producto.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/hH8AAAAASUVORK5CYII='));
}

it('protects all product screens and starts with an empty catalog', function () {
    $this->get('/admin/products')->assertRedirect('/login');
    $this->get('/admin/products/create')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/products')->assertForbidden();

    foreach ([Role::SuperAdmin, Role::Admin, Role::Operator] as $roleName) {
        $this->actingAs(productAdmin($roleName))->get('/admin/products')
            ->assertOk()->assertSeeLivewire('admin.products')->assertSee('Aún no hay productos');
        $this->get('/admin/products/create')->assertOk()->assertSeeLivewire('admin.product-form');
    }

    $product = Product::factory()->create();
    $this->get(route('admin.products.edit', $product))->assertOk()->assertSeeLivewire('admin.product-form');
});

it('creates a draft with one default presentation without publishing it', function () {
    $category = Category::factory()->create();
    $user = productAdmin();

    Livewire::actingAs($user)->test('admin.product-form')
        ->assertSet('status', Product::Draft)
        ->assertSet('presentations.0.name', 'Única')
        ->set('name', 'Libreta Gatito')
        ->set('categoryId', (string) $category->id)
        ->set('description', 'Una libreta ilustrada.')
        ->set('presentations.0.price', '3500.00')
        ->set('presentations.0.stock', '8')
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::query()->sole();
    expect($product->status)->toBe(Product::Draft);
    expect($product->presentations()->count())->toBe(1);
    expect($product->presentations()->sole()->stock)->toBe(8);
    expect($product->presentations()->sole()->price)->toBe('3500.00');
    expect(Product::availableInCatalog()->count())->toBe(0);
});

it('requires a complete product before publishing and stores its main image', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $user = productAdmin();

    $component = Livewire::actingAs($user)->test('admin.product-form')
        ->set('name', 'Lámina Jardín')
        ->set('categoryId', (string) $category->id)
        ->set('description', 'Lámina ilustrada para decorar.')
        ->set('presentations.0.price', '12000')
        ->set('status', Product::Active)
        ->call('save')
        ->assertHasErrors(['mainImage']);

    expect(Product::query()->count())->toBe(0);

    $component->set('mainImage', productImageUpload())
        ->set('additionalImages', [productImageUpload()])
        ->call('save')
        ->assertHasNoErrors();

    $product = Product::query()->sole();
    expect($product->status)->toBe(Product::Active);
    expect(Product::availableInCatalog()->count())->toBe(1);
    expect($product->images()->count())->toBe(2);
    Storage::disk('public')->assertExists($product->primaryImage->path);

    Livewire::actingAs($user)->test('admin.products')->call('toggleStatus', $product->id)
        ->assertSee('Producto desactivado.');
    expect($product->fresh()->status)->toBe(Product::Inactive);
    expect(Product::availableInCatalog()->count())->toBe(0);
});

it('edits presentations, validates price and globally unique SKUs', function () {
    $category = Category::factory()->create();
    $subcategory = Subcategory::factory()->for($category)->create();
    $product = Product::factory()->for($category)->create();
    $existing = ProductPresentation::factory()->for($product)->create(['name' => 'A5', 'sku' => 'LAM-A5', 'price' => '9000.00']);
    $otherProduct = Product::factory()->for($category)->create();
    ProductPresentation::factory()->for($otherProduct)->create(['sku' => 'TAKEN']);
    $user = productAdmin();

    $component = Livewire::actingAs($user)->test('admin.product-form', ['productId' => $product->id])
        ->set('subcategoryId', (string) $subcategory->id)
        ->call('addPresentation')
        ->set('presentations.1.name', 'A4')
        ->set('presentations.1.sku', 'taken')
        ->set('presentations.1.price', '-1')
        ->call('save')
        ->assertHasErrors(['presentations.1.price']);

    $component->set('presentations.1.price', '15000.00')
        ->call('save')
        ->assertHasErrors(['presentations.1.sku']);

    $component->set('presentations.1.sku', 'LAM-A4')
        ->set('presentations.1.stock', '4')
        ->call('save')
        ->assertHasNoErrors();

    expect($product->fresh()->subcategory_id)->toBe($subcategory->id);
    expect($existing->fresh()->sku)->toBe('LAM-A5');
    expect($product->presentations()->count())->toBe(2);
    expect($product->presentations()->where('sku', 'LAM-A4')->sole()->stock)->toBe(4);
});

it('rejects a subcategory from a different category', function () {
    $category = Category::factory()->create();
    $otherCategory = Category::factory()->create();
    $subcategory = Subcategory::factory()->for($otherCategory)->create();

    Livewire::actingAs(productAdmin())->test('admin.product-form')
        ->set('name', 'Sticker')
        ->set('categoryId', (string) $category->id)
        ->set('subcategoryId', (string) $subcategory->id)
        ->call('save')
        ->assertHasErrors(['subcategoryId']);

    expect(Product::query()->count())->toBe(0);
});

it('replaces and removes product images through Laravel storage', function () {
    Storage::fake('public');
    $category = Category::factory()->create();
    $product = Product::factory()->for($category)->create();
    Storage::disk('public')->put('products/old.jpg', 'old');
    Storage::disk('public')->put('products/extra.jpg', 'extra');
    $old = ProductImage::factory()->for($product)->create(['path' => 'products/old.jpg', 'is_primary' => true]);
    $extra = ProductImage::factory()->for($product)->create(['path' => 'products/extra.jpg']);

    Livewire::actingAs(productAdmin())->test('admin.product-form', ['productId' => $product->id])
        ->call('toggleImageRemoval', $extra->id)
        ->set('mainImage', productImageUpload())
        ->call('save')
        ->assertHasNoErrors();

    expect(ProductImage::query()->where('product_id', $product->id)->count())->toBe(1);
    expect($product->fresh()->primaryImage->path)->not->toBe($old->path);
    Storage::disk('public')->assertMissing('products/old.jpg');
    Storage::disk('public')->assertMissing('products/extra.jpg');
    Storage::disk('public')->assertExists($product->fresh()->primaryImage->path);
});

it('filters products and prevents activating an incomplete draft', function () {
    $category = Category::factory()->create();
    $otherCategory = Category::factory()->create();
    Product::factory()->for($category)->create(['name' => 'Libreta Gatito', 'slug' => 'libreta-gatito']);
    $other = Product::factory()->for($otherCategory)->create(['name' => 'Lámina Nubes', 'slug' => 'lamina-nubes']);

    Livewire::actingAs(productAdmin())->test('admin.products')
        ->set('search', 'gatito')
        ->assertSee('Libreta Gatito')
        ->assertDontSee('Lámina Nubes')
        ->set('search', '')
        ->set('categoryId', (string) $otherCategory->id)
        ->assertSee('Lámina Nubes')
        ->assertDontSee('Libreta Gatito')
        ->call('toggleStatus', $other->id)
        ->assertSee('Completa la descripción');

    expect($other->fresh()->status)->toBe(Product::Draft);
});

it('keeps an active product out of the public catalog when its classification or presentation is inactive', function () {
    $category = Category::factory()->create();
    $subcategory = Subcategory::factory()->for($category)->create();
    $product = Product::factory()->for($category)->create(['subcategory_id' => $subcategory->id, 'status' => Product::Active]);
    $presentation = ProductPresentation::factory()->for($product)->create(['price' => '4500.00']);
    ProductImage::factory()->for($product)->create(['is_primary' => true]);

    expect(Product::availableInCatalog()->count())->toBe(1);

    $category->update(['is_active' => false]);
    expect(Product::availableInCatalog()->count())->toBe(0);

    $category->update(['is_active' => true]);
    $subcategory->update(['is_active' => false]);
    expect(Product::availableInCatalog()->count())->toBe(0);

    $subcategory->update(['is_active' => true]);
    $presentation->update(['is_active' => false]);
    expect(Product::availableInCatalog()->count())->toBe(0);
});
