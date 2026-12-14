<?php

use App\Models\Category;
use App\Models\Role;
use App\Models\Subcategory;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Livewire\Livewire;

function categoryAdmin(string $roleName = Role::Admin): User
{
    $role = Role::factory()->create(['name' => $roleName]);

    return User::factory()->for($role)->create();
}

it('protects the category page and renders it for each administrative role', function () {
    $this->get('/admin/categories')->assertRedirect('/login');
    $this->actingAs(User::factory()->create())->get('/admin/categories')->assertForbidden();

    foreach ([Role::SuperAdmin, Role::Admin, Role::Operator] as $roleName) {
        $user = categoryAdmin($roleName);
        $this->actingAs($user)->get('/admin/categories')
            ->assertOk()
            ->assertSeeLivewire('admin.categories')
            ->assertSee('Aún no hay categorías');
    }
});

it('creates and edits categories with validation and keeps the accordion open', function () {
    $user = categoryAdmin();

    $component = Livewire::actingAs($user)->test('admin.categories')
        ->call('startCreatingCategory')
        ->assertSet('modalOpen', true)
        ->assertSee('Nueva categoría')
        ->set('categoryForm.name', 'Papelería')
        ->set('categoryForm.sort_order', '10')
        ->call('saveCategory')
        ->assertHasNoErrors()
        ->assertSet('modalOpen', false)
        ->assertSee('Categoría creada correctamente.');

    $category = Category::query()->sole();
    expect($category->slug)->toBe('papeleria');
    $component->assertSet('expandedCategoryId', $category->id)
        ->call('startEditingCategory', $category->id)
        ->assertSet('modalOpen', true)
        ->assertSee('Editar categoría')
        ->set('categoryForm.name', 'Papelería y más')
        ->set('categoryForm.sort_order', '25')
        ->call('saveCategory')
        ->assertHasNoErrors()
        ->assertSet('modalOpen', false)
        ->assertSet('expandedCategoryId', $category->id);

    expect($category->fresh()->slug)->toBe('papeleria');
    expect($category->fresh()->sort_order)->toBe(25);

    $component->call('startCreatingCategory')
        ->set('categoryForm.name', 'Papeleria')
        ->call('saveCategory')
        ->assertHasErrors(['categoryForm.name'])
        ->assertSet('modalOpen', true);

    $component->set('categoryForm.name', 'Otra categoría')
        ->set('categoryForm.sort_order', '-1')
        ->call('saveCategory')
        ->assertHasErrors(['categoryForm.sort_order']);
});

it('adds and edits subcategories in a modal with scoped uniqueness', function () {
    $user = categoryAdmin();
    $category = Category::factory()->create(['name' => 'Papelería', 'slug' => 'papeleria']);
    $other = Category::factory()->create();

    $component = Livewire::actingAs($user)->test('admin.categories')
        ->call('startAddingSubcategory', $category->id)
        ->assertSet('modalOpen', true)
        ->assertSet('expandedCategoryId', $category->id)
        ->set('subcategoryForm.name', 'Stickers')
        ->set('subcategoryForm.sort_order', '10')
        ->call('saveSubcategory')
        ->assertHasNoErrors()
        ->assertSet('modalOpen', false)
        ->assertSet('expandedCategoryId', $category->id)
        ->assertSee('Subcategoría creada correctamente.');

    $subcategory = $category->subcategories()->sole();
    $component->call('startAddingSubcategory', $category->id)
        ->set('subcategoryForm.name', 'Stickers')
        ->call('saveSubcategory')
        ->assertHasErrors(['subcategoryForm.name'])
        ->assertSet('modalOpen', true);

    $component->set('subcategoryForm.name', 'Stíckers')
        ->call('saveSubcategory')
        ->assertHasErrors(['subcategoryForm.name']);

    $component->call('startEditingSubcategory', $subcategory->id)
        ->assertSet('modalOpen', true)
        ->set('subcategoryForm.name', 'Stickers especiales')
        ->call('saveSubcategory')
        ->assertHasNoErrors()
        ->assertSet('modalOpen', false)
        ->assertSet('expandedCategoryId', $category->id);

    expect($subcategory->fresh()->slug)->toBe('stickers');
    Subcategory::factory()->for($other)->create(['name' => 'Stickers', 'slug' => 'stickers']);
    expect(Subcategory::query()->count())->toBe(2);
});

it('keeps only one accordion open and closes the shared modal without saving', function () {
    $user = categoryAdmin();
    $first = Category::factory()->create();
    $second = Category::factory()->create();

    Livewire::actingAs($user)->test('admin.categories')
        ->call('toggleCategory', $first->id)
        ->assertSet('expandedCategoryId', $first->id)
        ->call('toggleCategory', $second->id)
        ->assertSet('expandedCategoryId', $second->id)
        ->call('startAddingSubcategory', $second->id)
        ->assertSet('modalOpen', true)
        ->call('cancelModal')
        ->assertSet('modalOpen', false)
        ->assertSet('expandedCategoryId', $second->id);

    expect(Subcategory::query()->count())->toBe(0);
});

it('toggles visibility without deleting related records and filters the catalog', function () {
    $user = categoryAdmin();
    $category = Category::factory()->create();
    $subcategory = Subcategory::factory()->for($category)->create();

    Livewire::actingAs($user)->test('admin.categories')
        ->call('toggleSubcategoryStatus', $subcategory->id)
        ->assertSet('expandedCategoryId', $category->id);
    expect(Subcategory::availableInCatalog()->count())->toBe(0);

    Livewire::actingAs($user)->test('admin.categories')
        ->call('toggleSubcategoryStatus', $subcategory->id)
        ->call('toggleCategoryStatus', $category->id);
    expect(Category::availableInCatalog()->count())->toBe(0);
    expect(Subcategory::availableInCatalog()->count())->toBe(0);
    expect($category->subcategories()->count())->toBe(1);
});

it('seeds validated categories idempotently', function () {
    $seeder = new CategorySeeder;
    $seeder->run();
    Category::query()->where('slug', 'papeleria')->firstOrFail()->update(['name' => 'Papelería renovada', 'is_active' => false]);
    $seeder->run();

    expect(Category::query()->count())->toBe(4);
    expect(Subcategory::query()->count())->toBe(10);
    expect(Category::query()->orderBy('sort_order')->pluck('name')->all())
        ->toBe(['Papelería renovada', 'Accesorios', 'Ilustraciones', 'Colecciones']);
    expect(Category::query()->where('slug', 'papeleria')->firstOrFail()->is_active)->toBeFalse();
});
