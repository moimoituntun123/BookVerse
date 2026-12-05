<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('opens the admin dashboard after a successful admin login', function () {
    $admin = User::factory()->create([
        'role' => 3,
        'account_status' => true,
        'password' => 'Password123',
    ]);

    $this->post(route('login.submit'), [
        'email' => $admin->email,
        'password' => 'Password123',
    ])->assertRedirect(route('admin.dashboard'));

    $this->assertAuthenticatedAs($admin);
    $this->get(route('admin.dashboard'))
        ->assertOk()
        ->assertSee('admin-assets/dashboard.js');

    expect(is_dir(public_path('admin')))->toBeFalse();
});

it('shows the login error and preserves the email after a wrong password', function () {
    $user = User::factory()->create([
        'password' => 'Password123',
        'account_status' => 1,
    ]);

    $response = $this->from(route('login'))->post(route('login.submit'), [
        'email' => $user->email,
        'password' => 'WrongPassword123',
    ]);

    $response->assertRedirect(route('login'));
    $this->assertGuest();

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Sai tài khoản hoặc mật khẩu.')
        ->assertSee('value="'.$user->email.'"', false)
        ->assertSee('name="_token"', false)
        ->assertDontSee('WrongPassword123');
});

it('opens the staff dashboard after a successful staff login', function () {
    $staff = User::factory()->create([
        'name' => 'Nguyễn Văn Bình',
        'role' => 2,
        'account_status' => true,
        'password' => 'Password123',
    ]);

    $this->post(route('login.submit'), [
        'email' => $staff->email,
        'password' => 'Password123',
    ])->assertRedirect(route('staff.dashboard'));

    $this->assertAuthenticatedAs($staff);
    $this->get(route('staff.dashboard'))
        ->assertOk()
        ->assertSee('Nguyễn Văn Bình')
        ->assertSee('staff-assets/navigation.js')
        ->assertSee('staff-assets/dashboard.css');
});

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
