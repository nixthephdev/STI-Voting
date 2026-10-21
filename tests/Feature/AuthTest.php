<?php

use App\Livewire\Auth\ChangePassword;
use App\Livewire\Auth\Login;
use App\Models\User;
use Livewire\Livewire;

it('renders the login page', function () {
    $this->get('/login')->assertOk()->assertSee('Student ID');
});

it('logs a student in with their Student ID', function () {
    $user = User::factory()->create(['student_id' => '02000123456']);

    Livewire::test(Login::class)
        ->set('form.login', '02000123456')
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    $this->assertAuthenticatedAs($user);
    expect($user->fresh()->last_login_at)->not->toBeNull();
    $this->get('/')->assertRedirect(route('dashboard'));
});

it('logs an admin in with their email', function () {
    $admin = User::factory()->admin()->create(['email' => 'admin@sti.edu']);

    Livewire::test(Login::class)
        ->set('form.login', 'admin@sti.edu')
        ->set('form.password', 'password')
        ->call('login');

    $this->assertAuthenticatedAs($admin);
    $this->get('/')->assertRedirect(route('admin.dashboard'));
});

it('rejects a wrong password', function () {
    User::factory()->create(['student_id' => '02000123456']);

    Livewire::test(Login::class)
        ->set('form.login', '02000123456')
        ->set('form.password', 'wrong')
        ->call('login')
        ->assertHasErrors('form.login');

    $this->assertGuest();
});

it('rate limits login to 5 attempts per minute', function () {
    User::factory()->create(['student_id' => '02000123456']);

    foreach (range(1, 5) as $i) {
        Livewire::test(Login::class)->set('form.login', '02000123456')->set('form.password', 'wrong')->call('login');
    }

    // Even the right password is refused while locked out.
    Livewire::test(Login::class)
        ->set('form.login', '02000123456')
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.login');

    $this->assertGuest();
});

it('refuses deactivated accounts', function () {
    User::factory()->inactive()->create(['student_id' => '02000123456']);

    Livewire::test(Login::class)
        ->set('form.login', '02000123456')
        ->set('form.password', 'password')
        ->call('login')
        ->assertHasErrors('form.login');

    $this->assertGuest();
});

it('forces a password change on first login', function () {
    $user = User::factory()->mustChangePassword()->create();

    $this->actingAs($user)->get(route('dashboard'))->assertRedirect(route('password.change'));

    Livewire::actingAs($user)->test(ChangePassword::class)
        ->set('current_password', 'password')
        ->set('password', 'NewPass123')
        ->set('password_confirmation', 'NewPass123')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('home'));

    expect($user->fresh()->must_change_password)->toBeFalse();
    $this->actingAs($user->fresh())->get(route('dashboard'))->assertOk();
});

it('blocks students from admin routes with 403', function () {
    $this->actingAs(User::factory()->create())->get(route('admin.dashboard'))->assertForbidden();
});

it('blocks admins from student routes with 403', function () {
    $this->actingAs(User::factory()->admin()->create())->get(route('dashboard'))->assertForbidden();
});

it('redirects guests to login', function () {
    $this->get(route('dashboard'))->assertRedirect(route('login'));
});
