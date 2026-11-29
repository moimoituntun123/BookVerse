<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('records successful admin sign-in, account changes and sign-out', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true, 'password' => 'Password123']);
    $customer = User::factory()->create(['role' => 1, 'account_status' => true]);

    $this->post(route('login.submit'), ['email' => $admin->email, 'password' => 'Password123'])
        ->assertRedirect(route('admin.dashboard'));
    $this->patchJson(route('admin.users.status', $customer), ['account_status' => false])->assertOk();
    $this->patchJson(route('admin.users.status', $admin), ['account_status' => false])->assertForbidden();

    $this->get(route('admin.activity.index'))->assertOk()
        ->assertSeeInOrder(['Khóa tài khoản #'.$customer->getKey(), 'Đăng nhập khu vực quản trị'])
        ->assertDontSee('Bản demo');

    $this->post(route('logout'))->assertRedirect(route('login'));
    $this->assertDatabaseHas('admin_activity_logs', ['admin_id' => $admin->getKey(), 'action' => 'Đăng xuất khỏi tài khoản quản trị']);
    $this->assertDatabaseCount('admin_activity_logs', 3);
});

it('shows and exports only the signed-in admin activity', function () {
    $admin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $otherAdmin = User::factory()->create(['role' => 3, 'account_status' => true]);
    $target = User::factory()->create(['role' => 1, 'account_status' => true]);

    $this->actingAs($admin)->patchJson(route('admin.users.status', $target), ['account_status' => false])->assertOk();
    $this->actingAs($otherAdmin)->patchJson(route('admin.users.status', $target), ['account_status' => true])->assertOk();

    $this->get(route('admin.activity.index'))->assertOk()
        ->assertSee('Mở khóa tài khoản #'.$target->getKey())
        ->assertDontSee('Khóa tài khoản #'.$target->getKey());
    $response = $this->get(route('admin.activity.export'))->assertDownload('bookverse-nhat-ky.csv');
    expect($response->streamedContent())->toContain('Mở khóa tài khoản #'.$target->getKey())
        ->not->toContain('Khóa tài khoản #'.$target->getKey());
});

it('protects the activity page and export from guests and staff', function () {
    $this->get(route('admin.activity.index'))->assertRedirect(route('login'));
    $this->actingAs(User::factory()->create(['role' => 2, 'account_status' => true]))
        ->get(route('admin.activity.export'))->assertForbidden();
});
