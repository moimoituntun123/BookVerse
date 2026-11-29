<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('displays the logged-in customer name on the home page', function () {
    $user = User::factory()->create([
        'name' => 'Nguyễn Thị An',
        'email' => 'nguyen.an@example.com',
        'password' => 'Password123',
        'role' => 1,
        'account_status' => 1,
    ]);

    $response = $this->post(route('login.submit'), [
        'email' => $user->email,
        'password' => 'Password123',
    ]);

    $response->assertRedirect(route('home'))
        ->assertSessionHas('demo_user.name', 'Nguyễn Thị An');
    $this->assertAuthenticatedAs($user);

    $this->get(route('home'))
        ->assertOk()
        ->assertSee('Nguyễn Thị An')
        ->assertSee('href="'.route('profile.edit').'"', false)
        ->assertDontSee('Đăng xuất');
});

it('provides logout actions on the admin and staff dashboards', function (int $role, string $dashboardRoute) {
    $user = new User([
        'role' => $role,
        'account_status' => 1,
    ]);

    $response = $this->actingAs($user)->get(route($dashboardRoute));

    $response->assertOk()
        ->assertSee(route('logout'), false)
        ->assertSee('method="POST"', false)
        ->assertSee('Đăng xuất');
})->with([
    'admin' => [3, 'admin.dashboard'],
    'staff' => [2, 'staff.dashboard'],
]);

it('logs out admin and staff users and redirects them to the login page', function (int $role) {
    $user = new User([
        'role' => $role,
        'account_status' => 1,
    ]);

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('login'));
    $this->assertGuest();
})->with([
    'admin' => [3],
    'staff' => [2],
]);
