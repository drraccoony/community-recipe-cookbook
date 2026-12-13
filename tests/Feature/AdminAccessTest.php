<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

test('guests are sent to the admin login page', function () {
    $this->get(route('admin.recipes.index'))->assertRedirect(route('admin.login'));
});

test('users who are not admins cannot open the admin area', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.recipes.index'))
        ->assertForbidden();
});

test('an admin can log in and lands on the review queue', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertRedirect(route('admin.recipes.index'));

    $this->assertAuthenticatedAs($admin);
});

test('a wrong password is rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password'])
        ->assertSessionHasErrors(['email' => 'These credentials do not match our records.']);

    $this->assertGuest();
});

test('repeated failed logins are throttled', function () {
    $admin = User::factory()->admin()->create();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'wrong-password']);
    }

    $this->post(route('admin.login.store'), ['email' => $admin->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an admin can log out', function () {
    $this->actingAs(User::factory()->admin()->create())
        ->post(route('admin.logout'))
        ->assertRedirect(route('home'));

    $this->assertGuest();
});

test('the make-admin command creates an admin account', function () {
    $this->artisan('cookbook:make-admin', ['email' => 'editor@example.com', '--name' => 'Editor'])
        ->expectsQuestion('Password for editor@example.com', 'a-long-enough-password')
        ->assertSuccessful();

    $user = User::where('email', 'editor@example.com')->sole();

    expect($user->is_admin)->toBeTrue()
        ->and($user->name)->toBe('Editor');
});

test('the make-admin command can generate a password instead of prompting', function () {
    $this->artisan('cookbook:make-admin', ['email' => 'editor@example.com', '--generate-password' => true])
        ->expectsOutputToContain('Password: ')
        ->assertSuccessful();

    expect(User::where('email', 'editor@example.com')->sole()->is_admin)->toBeTrue();
});
