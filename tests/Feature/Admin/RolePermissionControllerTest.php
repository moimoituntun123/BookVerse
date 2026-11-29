<?php

use App\Models\User;
use App\Support\RolePermissions;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('saves permissions and loads them into the admin dashboard', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $permissions = array_fill_keys(array_keys(RolePermissions::TITLES), []);
    $permissions['reports'] = ['NHAN_VIEN'];

    $this->actingAs($admin)->putJson(route('admin.permissions.update'), ['permissions' => $permissions])
        ->assertOk()->assertJsonPath('message', 'Đã lưu ma trận phân quyền.');

    $this->assertDatabaseHas('role_permissions', ['permission' => 'reports', 'role' => 2, 'allowed' => true]);
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Lưu ma trận phân quyền']);
    $this->assertDatabaseHas('role_permissions', ['permission' => 'catalog', 'role' => 2, 'allowed' => false]);
    $this->assertDatabaseHas('role_permissions', ['permission' => 'permissions', 'role' => 3, 'allowed' => true]);

    $this->get(route('admin.dashboard', ['view' => 'roles']))->assertOk()
        ->assertViewHas('dashboardData', fn (array $data) => collect($data['permissions'])
            ->firstWhere('key', 'reports')['roles'] === ['NHAN_VIEN', 'QUAN_TRI_VIEN'])
        ->assertDontSee('Giao diện mẫu');
});

it('rejects changes to protected permissions and incomplete matrices', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $permissions = array_fill_keys(array_keys(RolePermissions::TITLES), []);
    $permissions['users'] = ['KHACH_HANG'];

    $this->actingAs($admin)->putJson(route('admin.permissions.update'), ['permissions' => $permissions])
        ->assertUnprocessable()->assertJsonValidationErrors('permissions.users.0');

    $this->putJson(route('admin.permissions.update'), ['permissions' => ['catalog' => []]])
        ->assertUnprocessable()->assertJsonValidationErrors('permissions');

    $this->assertDatabaseHas('role_permissions', ['permission' => 'users', 'role' => 1, 'allowed' => false]);
});

it('denies permission updates from accounts without the admin role', function () {
    $staff = User::factory()->create(['role' => 2, 'account_status' => true]);

    $this->actingAs($staff)->putJson(route('admin.permissions.update'), ['permissions' => []])
        ->assertForbidden();
});
