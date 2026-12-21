<?php

it('sends visitors to the login page', function () {
    $response = $this->get('/');

    $response->assertRedirect('/login');
});
