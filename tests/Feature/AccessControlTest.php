<?php

use App\Models\User;

/*
| Who can open which pages. These guard the Owner-only modules, the login
| rules and the security fixes, so a later change cannot quietly undo them.
*/

test('guests are sent to the login page', function (string $url) {
    $this->get($url)->assertRedirect('/login');
})->with(['/dashboard', '/pos', '/laundry', '/users', '/finance', '/inventory/items', '/purchases']);

test('staff cannot open owner-only pages', function (string $url) {
    $this->actingAs(makeUser('Staff'))->get($url)->assertForbidden();
})->with(['/dashboard', '/users', '/finance', '/inventory/items', '/inventory/low-stock', '/purchases']);

test('staff can open the point of sale and laundry pages', function (string $url) {
    $this->actingAs(makeUser('Staff'))->get($url)->assertOk();
})->with(['/pos', '/laundry']);

test('staff cannot create user accounts', function () {
    $owner = makeUser('Owner');
    $staff = makeUser('Staff');

    $this->actingAs($staff)
        ->post('/users', [
            'name' => 'Sneaky',
            'email' => 'sneaky@example.com',
            'password' => 'Password123',
            'password_confirmation' => 'Password123',
            'role_id' => $owner->role_id,
        ])
        ->assertForbidden();

    expect(User::where('email', 'sneaky@example.com')->exists())->toBeFalse();
});

test('an archived account is signed out on its next page', function () {
    $this->actingAs(makeUser('Staff', active: false))
        ->get('/pos')
        ->assertRedirect('/login');

    $this->assertGuest();
});

test('an archived account cannot log in', function () {
    $user = makeUser('Staff', active: false);

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('an account without a role cannot log in', function () {
    $user = User::factory()->create();

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('the owner can open user management', function () {
    $this->actingAs(makeUser('Owner'))->get('/users')->assertOk();
});

test('the forgot password email pages are switched off', function (string $method, string $url) {
    $this->call($method, $url)->assertNotFound();
})->with([
    ['GET', '/forgot-password'],
    ['POST', '/forgot-password'],
    ['GET', '/reset-password/some-token'],
    ['POST', '/reset-password'],
]);

test('an idle sign out returns to the login page with a notice', function () {
    $this->actingAs(makeUser('Staff'))
        ->post('/logout', ['reason' => 'idle'])
        ->assertRedirect('/login')
        ->assertSessionHas('status');

    $this->assertGuest();
});

test('pages carry the security headers', function () {
    $this->get('/login')
        ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
        ->assertHeader('X-Content-Type-Options', 'nosniff')
        ->assertHeader('Content-Security-Policy');
});

test('one account is locked after 20 wrong passwords from many devices', function () {
    $user = makeUser('Owner');

    foreach (range(1, 20) as $try) {
        $this->withServerVariables(['REMOTE_ADDR' => "10.0.0.{$try}"])
            ->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);
    }

    // Even the right password from a new device waits until the lock ends.
    $this->withServerVariables(['REMOTE_ADDR' => '10.0.1.1'])
        ->post('/login', ['email' => $user->email, 'password' => 'password'])
        ->assertSessionHasErrors('email');

    $this->assertGuest();
});

test('pages ask search engines not to list them', function () {
    $this->get('/login')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
});
