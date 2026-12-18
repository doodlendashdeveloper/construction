<?php

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Database\Seeders\ConstructionDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

uses(RefreshDatabase::class);

beforeEach(function (): void {
    $this->seed([
        AdminUserSeeder::class,
        ConstructionDataSeeder::class,
    ]);

    $this->actingAs(User::where('email', 'admin@mail.com')->firstOrFail());
});

function permissionUser(string $email): User
{
    return User::where('email', $email)->firstOrFail();
}

test('admin can view roles and permission catalogue', function (): void {
    $this->get(route('roles.index'))
        ->assertOk()
        ->assertSee('Project Director')
        ->assertSee('Site Manager');

    $this->get(route('permissions.index'))
        ->assertOk()
        ->assertSee('operational.approve');
});

test('non-admin roles cannot manage roles or permissions', function (): void {
    $this->actingAs(permissionUser('asma.noor@odconstruction.local')); // PM

    $this->get(route('roles.index'))->assertForbidden();
    $this->get(route('permissions.index'))->assertForbidden();
    $this->post(route('roles.store'), ['name' => 'Custom'])->assertForbidden();
});

test('admin can create a custom role and its permissions take effect', function (): void {
    $this->post(route('roles.store'), [
        'name' => 'Site Engineer',
        'permissions' => ['demands.', 'utilizations.', 'requests.', 'operational.submit'],
    ])->assertRedirect(route('roles.index'));

    $this->assertDatabaseHas('roles', ['name' => 'Site Engineer']);
    expect(Role::findByName('Site Engineer')->permissions->pluck('name')->all())
        ->toContain('demands.', 'operational.submit')
        ->not->toContain('reports.');

    $engineer = User::factory()->create([
        'name' => 'Site Engineer',
        'email' => 'engineer@odconstruction.local',
        'role' => 'Site Engineer',
        'status' => 'active',
    ]);

    $this->actingAs($engineer);

    $this->get(route('demands.index'))->assertOk();
    $this->get(route('requests.index'))->assertOk();
    $this->get(route('reports.index'))->assertForbidden();
    $this->get(route('users.index'))->assertForbidden();
});

test('editing a system role permission set changes access', function (): void {
    $architectRole = Role::findByName('Architect');
    $architectRole->syncPermissions($architectRole->permissions->pluck('name')->reject(fn ($n) => $n === 'stages.')->all());

    $this->actingAs(permissionUser('usman.t@odconstruction.local'));

    $this->get(route('stages.index'))->assertForbidden();
    $this->get(route('media.index'))->assertOk();
});

test('system roles cannot be renamed or deleted', function (): void {
    $hod = Role::findByName('HOD');

    $this->put(route('roles.update', $hod), [
        'name' => 'Head of Department',
        'permissions' => $hod->permissions->pluck('name')->all(),
    ])->assertSessionHas('error');

    $this->assertDatabaseHas('roles', ['name' => 'HOD']);
    $this->assertDatabaseMissing('roles', ['name' => 'Head of Department']);

    $this->delete(route('roles.destroy', $hod))
        ->assertRedirect(route('roles.index'))
        ->assertSessionHas('error');
});

test('custom role with assigned users cannot be deleted', function (): void {
    Role::create(['name' => 'Site Engineer', 'guard_name' => 'web'])
        ->syncPermissions([Permission::findByName('demands.', 'web')->name]);

    User::factory()->create([
        'name' => 'Engineer',
        'email' => 'eng@odconstruction.local',
        'role' => 'Site Engineer',
    ]);

    $role = Role::findByName('Site Engineer');

    $this->delete(route('roles.destroy', $role))
        ->assertRedirect(route('roles.index'))
        ->assertSessionHas('error');
});

test('custom role can be renamed and users follow', function (): void {
    $role = Role::create(['name' => 'Site Engineer', 'guard_name' => 'web']);

    $user = User::factory()->create([
        'name' => 'Engineer',
        'email' => 'eng2@odconstruction.local',
        'role' => 'Site Engineer',
    ]);

    $this->put(route('roles.update', $role), [
        'name' => 'Field Engineer',
        'permissions' => [],
    ])->assertRedirect(route('roles.index'));

    expect($user->fresh()->role)->toBe('Field Engineer');
    $this->assertDatabaseMissing('roles', ['name' => 'Site Engineer']);
});
