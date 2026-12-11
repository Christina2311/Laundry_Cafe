<?php

/*
| Help: the User Manual inside the system. Staff are sent only the parts
| they use; the Owner gets every part.
*/

test('guests are sent to the login page from help', function () {
    $this->get('/help')->assertRedirect('/login');
});

test('staff see only their parts of the manual', function () {
    $this->actingAs(makeUser('Staff'))
        ->get('/help')
        ->assertOk()
        ->assertSee('<span class="jlc-help-badge">Staff</span> guide', false)
        ->assertSee('Getting started')
        ->assertSee('Point Of Sale: café orders')
        ->assertSee('Laundry page')
        ->assertSee('Messages you may see')
        ->assertDontSee('Inventory Management</a>', false)
        ->assertDontSee('id="dashboard"', false)
        ->assertDontSee('id="users"', false)
        ->assertDontSee('id="finance"', false);
});

test('the owner sees every part of the manual', function () {
    $this->actingAs(makeUser('Owner'))
        ->get('/help')
        ->assertOk()
        ->assertSee('Full guide (<span class="jlc-help-badge">Owner</span>)', false)
        ->assertSee('id="dashboard"', false)
        ->assertSee('id="inventory"', false)
        ->assertSee('id="users"', false)
        ->assertSee('id="messages"', false);
});

test('the help link is in the sidebar for everyone', function (string $role) {
    $this->actingAs(makeUser($role))
        ->get('/settings')
        ->assertSee('title="Help"', false);
})->with(['Owner', 'Staff']);
