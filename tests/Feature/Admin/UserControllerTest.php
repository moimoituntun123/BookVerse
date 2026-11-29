<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

it('loads database accounts on the admin dashboard', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $staff = User::factory()->create([
        'role' => 2,
        'phone_number' => '0901234567',
        'account_status' => false,
    ]);

    $this->actingAs($admin)->get(route('admin.dashboard'))
        ->assertOk()
        ->assertViewHas('dashboardData', function (array $data) use ($admin, $staff): bool {
            $account = $data['users'][0];

            return $data['currentAdmin'] === (string) $admin->getKey()
                && $account['id'] === (string) $staff->getKey()
                && $account['email'] === $staff->email
                && $account['phone'] === '0901234567'
                && $account['role'] === 'NHAN_VIEN'
                && $account['status'] === 'locked'
                && ! array_key_exists('password', $account);
        });
});

it('creates an account with a hashed password', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);

    $this->actingAs($admin)->postJson(route('admin.users.store'), [
        'name' => 'Nguyễn Văn An',
        'email' => 'an@example.com',
        'phone_number' => '',
        'password' => 'Password123',
        'role' => '2',
        'account_status' => '1',
    ])->assertCreated()
        ->assertJsonPath('data.email', 'an@example.com')
        ->assertJsonMissingPath('data.password');

    $account = User::query()->where('email', 'an@example.com')->sole();
    expect(Hash::check('Password123', $account->password))->toBeTrue()
        ->and($account->role)->toBe(2);
});

it('updates account details and role in the database', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $account = User::factory()->create(['role' => 1]);

    $this->actingAs($admin)->patchJson(route('admin.users.update', $account), [
        'name' => 'Tên đã cập nhật',
        'email' => 'updated@example.com',
        'phone_number' => '0912345678',
        'role' => 2,
        'account_status' => true,
    ])->assertOk()->assertJsonPath('data.role', 'NHAN_VIEN');

    $this->assertDatabaseHas('users', [
        'user_id' => $account->getKey(),
        'name' => 'Tên đã cập nhật',
        'email' => 'updated@example.com',
        'phone_number' => '0912345678',
        'role' => 2,
        'email_verified_at' => null,
    ]);
});

it('persists account status changes', function (bool $active, string $status) {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $account = User::factory()->create(['account_status' => ! $active]);

    $this->actingAs($admin)->patchJson(route('admin.users.status', $account), [
        'account_status' => $active,
    ])->assertOk()->assertJsonPath('data.status', $status);

    expect($account->fresh()->account_status)->toBe($active);
})->with([
    'lock' => [false, 'locked'],
    'unlock' => [true, 'active'],
]);

it('prevents admins from changing their own role or locking themselves', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);

    $this->actingAs($admin)->patchJson(route('admin.users.update', $admin), [
        'name' => $admin->name,
        'email' => $admin->email,
        'phone_number' => null,
        'role' => 1,
        'account_status' => false,
    ])->assertUnprocessable()->assertJsonValidationErrors(['role', 'account_status']);

    $this->patchJson(route('admin.users.status', $admin), [
        'account_status' => false,
    ])->assertForbidden();

    $this->assertDatabaseHas('users', [
        'user_id' => $admin->getKey(),
        'role' => 3,
        'account_status' => true,
    ]);
});

it('denies account management to non-admin users', function (int $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    $this->postJson(route('admin.users.store'))->assertForbidden();
    $this->patchJson(route('admin.users.update', $user))->assertForbidden();
    $this->patchJson(route('admin.users.status', $user))->assertForbidden();
})->with([1, 2]);

it('rejects duplicate email addresses when creating an account', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);

    $this->actingAs($admin)->postJson(route('admin.users.store'), [
        'name' => 'Nguyễn Văn An',
        'email' => $admin->email,
        'phone_number' => null,
        'password' => 'Password123',
        'role' => 1,
        'account_status' => true,
    ])->assertUnprocessable()->assertJsonValidationErrors('email');

    $this->assertDatabaseCount('users', 1);
});
