<?php

use App\Models\User;

it('sends security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'DENY')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Referrer-Policy', 'same-origin');
});

it('uses a 30 minute idle session with http-only cookies', function () {
    expect(config('session.lifetime'))->toBe(30)
        ->and(config('session.http_only'))->toBeTrue();

    $this->actingAs(User::factory()->create())->get(route('dashboard'))
        ->assertSee('name="idle-timeout-minutes" content="30"', false);
});

it('never serializes password hashes', function () {
    expect(User::factory()->create()->toArray())->not->toHaveKey('password');
});

it('requires CSRF tokens on forms', function () {
    $this->actingAs(User::factory()->create())->get(route('dashboard'))->assertSee('name="_token"', false);
});
