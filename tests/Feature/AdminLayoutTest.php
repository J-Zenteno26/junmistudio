<?php

use App\Models\Role;
use App\Models\User;

it('renders the reusable administration layout for each authorized role', function (string $roleName, string $roleLabel) {
    $role = Role::factory()->create(['name' => $roleName]);
    $user = User::factory()->for($role)->create(['name' => 'Junmi Admin']);

    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee('Junmi Admin')
        ->assertSee($roleLabel)
        ->assertSee('Navegación principal')
        ->assertSee('aria-controls="admin-sidebar"', false)
        ->assertSee('Cerrar sesión')
        ->assertSee('Aún no hay métricas disponibles');
})->with([
    'super administrator' => [Role::SuperAdmin, 'Superadministrador'],
    'administrator' => [Role::Admin, 'Administrador'],
    'operator' => [Role::Operator, 'Operador'],
]);

it('escapes the authenticated user name in the dashboard and menu', function () {
    $role = Role::factory()->create(['name' => Role::Admin]);
    $user = User::factory()->for($role)->create(['name' => '<script>alert(1)</script>']);

    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee('&lt;script&gt;', false)
        ->assertDontSee('<script>alert(1)</script>', false);
});

it('keeps upcoming modules unavailable while showing their names', function () {
    $role = Role::factory()->create(['name' => Role::Admin]);
    $user = User::factory()->for($role)->create();

    $this->actingAs($user)->get('/admin')
        ->assertOk()
        ->assertSee('Productos')
        ->assertSee('Categorías')
        ->assertSee('Inventario')
        ->assertSee('Pedidos')
        ->assertSee('Clientes')
        ->assertSee('Descuentos')
        ->assertSee('Configuración')
        ->assertSee('Próximas secciones');

    foreach (['products', 'inventory', 'orders', 'customers', 'discounts', 'settings'] as $path) {
        $this->get('/admin/'.$path)->assertNotFound();
    }
});
