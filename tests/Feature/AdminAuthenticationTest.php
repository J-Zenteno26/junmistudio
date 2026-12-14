<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

it('renders the administrative login form', function () {
    $this->get('/login')
        ->assertOk()
        ->assertSee('Iniciar sesión')
        ->assertSee('Accede al panel administrativo')
        ->assertSee('name="_token"', false);
});

it('redirects guests to login from the administrative route', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('allows active administrative users to log in and regenerates the session', function (string $roleName) {
    $role = Role::factory()->create(['name' => $roleName]);
    $user = User::factory()->for($role)->create(['password' => 'correct-password']);
    $this->get('/login');
    $previousSessionId = session()->getId();

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
        ->assertRedirect('/admin');

    $this->assertAuthenticatedAs($user);
    expect(session()->getId())->not->toBe($previousSessionId);
    $this->get('/admin')->assertOk()->assertSee('Cerrar sesión');
})->with([Role::SuperAdmin, Role::Admin, Role::Operator]);

it('rejects an inactive user even with the right password', function () {
    $role = Role::factory()->create(['name' => Role::Admin]);
    $user = User::factory()->for($role)->create(['is_active' => false, 'password' => 'correct-password']);

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
});

it('rejects a user without an administrative role', function () {
    $user = User::factory()->create(['password' => 'correct-password']);

    $this->post('/login', ['email' => $user->email, 'password' => 'correct-password'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);

    $this->assertGuest();
});

it('shows Spanish errors for invalid credentials and missing fields', function () {
    $this->post('/login', ['email' => '', 'password' => ''])
        ->assertSessionHasErrors([
            'email' => 'El campo correo electrónico es obligatorio.',
            'password' => 'El campo contraseña es obligatorio.',
        ]);

    $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => trans('auth.failed')]);
});

it('locks out repeated failed login attempts', function () {
    for ($attempt = 0; $attempt < 5; $attempt++) {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
            ->assertSessionHasErrors('email');
    }

    $this->postJson('/login', ['email' => 'nobody@example.com', 'password' => 'wrong-password'])
        ->assertStatus(429)
        ->assertJsonValidationErrors('email')
        ->assertSee('Demasiados intentos.');
});

it('signs out and invalidates the administrative session', function () {
    $role = Role::factory()->create(['name' => Role::Admin]);
    $user = User::factory()->for($role)->create();
    $this->actingAs($user);

    $this->post('/logout')->assertRedirect('/');

    $this->assertGuest();
    $this->get('/admin')->assertRedirect('/login');
});

it('blocks an inactive user whose session already exists', function () {
    $role = Role::factory()->create(['name' => Role::Admin]);
    $user = User::factory()->for($role)->create(['is_active' => false]);

    $this->actingAs($user)->get('/admin')->assertRedirect('/login');

    $this->assertGuest();
});

it('forbids an authenticated user without an administrative role', function () {
    $user = User::factory()->create();

    $this->actingAs($user)->get('/admin')->assertForbidden();
});

it('does not expose a public registration route', function () {
    $this->get('/register')->assertNotFound();
    $this->post('/register')->assertNotFound();
});

it('seeds the three roles without creating a default user', function () {
    $this->seed(DatabaseSeeder::class);

    $this->assertDatabaseCount('roles', 3);
    $this->assertDatabaseHas('roles', ['name' => Role::SuperAdmin]);
    $this->assertDatabaseHas('roles', ['name' => Role::Admin]);
    $this->assertDatabaseHas('roles', ['name' => Role::Operator]);
    $this->assertDatabaseCount('users', 0);
});

it('creates an administrator only from supplied bootstrap settings', function () {
    $password = Str::random(24);
    config()->set('admin.bootstrap', [
        'name' => 'Test Administrator',
        'email' => 'administrator@example.test',
        'password' => $password,
    ]);

    $this->seed(AdminUserSeeder::class);

    $user = User::query()->where('email', 'administrator@example.test')->firstOrFail();
    expect(Hash::check($password, $user->password))->toBeTrue();
    expect($user->role?->name)->toBe(Role::SuperAdmin);
    expect($user->is_active)->toBeTrue();
});
