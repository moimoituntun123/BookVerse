<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('requires authentication to open the profile page', function () {
    $this->get(route('profile.edit'))
        ->assertRedirect(route('login'));
});

it('shows the authenticated users personal information', function () {
    $user = User::factory()->create([
        'name' => 'Nguyễn Thị An',
        'address' => '25 Hai Bà Trưng, Hà Nội',
        'phone_number' => '0912345678',
        'email' => 'nguyen.an@example.com',
        'date_of_birth' => '2000-05-16',
    ]);

    $this->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertSee('Nguyễn Thị An')
        ->assertSee('25 Hai Bà Trưng, Hà Nội')
        ->assertSee('0912345678')
        ->assertSee('nguyen.an@example.com')
        ->assertSee('2000-05-16')
        ->assertSee('action="'.route('logout').'"', false)
        ->assertSee('Đăng xuất');
});

it('updates the authenticated users personal information', function () {
    $user = User::factory()->create([
        'name' => 'Nguyễn Văn Cũ',
        'email' => 'old@example.com',
        'role' => 1,
        'account_status' => 1,
    ]);

    $response = $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => 'Nguyễn Văn Mới',
            'address' => '12 Láng Hạ, Hà Nội',
            'phone_number' => '0987654321',
            'email' => 'new@example.com',
            'date_of_birth' => '1998-12-20',
        ]);

    $response->assertRedirect(route('profile.edit'))
        ->assertSessionHas('success');

    $this->assertDatabaseHas('users', [
        'user_id' => $user->getKey(),
        'name' => 'Nguyễn Văn Mới',
        'address' => '12 Láng Hạ, Hà Nội',
        'phone_number' => '0987654321',
        'email' => 'new@example.com',
    ]);

    $user->refresh();
    expect($user->date_of_birth->toDateString())->toBe('1998-12-20');
});

it('stores an uploaded profile avatar in the avatars folder', function () {
    Storage::fake('public');

    $user = User::factory()->create();

    $this->actingAs($user)
        ->put(route('profile.update'), [
            'name' => $user->name,
            'email' => $user->email,
            'avatar' => UploadedFile::fake()->createWithContent(
                'avatar.png',
                base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADUlEQVR4nGP4z8AAAAMBAQDJ/pLvAAAAAElFTkSuQmCC')
            ),
        ])
        ->assertRedirect(route('profile.edit'));

    $user->refresh();

    expect(str_starts_with($user->avatar, 'avatars/'))->toBeTrue();
    Storage::disk('public')->assertExists($user->avatar);
});
